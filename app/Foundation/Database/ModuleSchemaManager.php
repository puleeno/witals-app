<?php

declare(strict_types=1);

namespace App\Foundation\Database;

use App\Foundation\Application;
use App\Foundation\Schema\MigrationRepository;
use App\Foundation\Schema\MigrationRunner;
use App\Foundation\Schema\MySqlSchemaCompiler;
use App\Foundation\Schema\SchemaDefinition;
use App\Foundation\Schema\SchemaDiff;
use App\Foundation\Schema\SchemaInspector;
use App\Foundation\Schema\SchemaLoader;
use App\Foundation\Schema\SchemaOperation;
use App\Foundation\Schema\SchemaRegistry;
use Cycle\Database\DatabaseProviderInterface;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates each module's declared database structure.
 *
 * Declared by `modules/<name>/schema.php` (PHP DSL) or the legacy
 * `schema.json`; both are normalised into a SchemaDefinition.
 *
 * Boot policy (DatabaseServiceProvider) is intentionally conservative:
 *   - only **missing tables** are created automatically,
 *   - ALTERs / drops happen exclusively through the CLI
 *     (`schema:apply`, `schema:migrate`, `schema:rollback`).
 */
class ModuleSchemaManager
{
    private SchemaLoader $loader;
    private SchemaInspector $inspector;
    private MySqlSchemaCompiler $compiler;
    private SchemaRegistry $registry;
    private MigrationRepository $repository;
    private MigrationRunner $runner;

    public function __construct(
        private readonly DatabaseProviderInterface $dbal,
        private readonly LoggerInterface $logger,
        private readonly ?Application $app = null,
    ) {
        $this->loader = new SchemaLoader($app, $logger);
        $this->inspector = new SchemaInspector($dbal);
        $this->compiler = new MySqlSchemaCompiler();
        $this->registry = new SchemaRegistry($dbal);
        $this->repository = new MigrationRepository($dbal);
        $this->runner = new MigrationRunner($dbal, $this->compiler, $this->repository, $logger);
    }

    // =========================================================================
    // Accessors used by the schema:* commands
    // =========================================================================

    public function loader(): SchemaLoader
    {
        return $this->loader;
    }

    public function inspector(): SchemaInspector
    {
        return $this->inspector;
    }

    public function compiler(): MySqlSchemaCompiler
    {
        return $this->compiler;
    }

    public function registry(): SchemaRegistry
    {
        return $this->registry;
    }

    public function repository(): MigrationRepository
    {
        return $this->repository;
    }

    public function runner(): MigrationRunner
    {
        return $this->runner;
    }

    /**
     * Resolve the physical table name for a logical name declared by a module.
     * A config override at `database.tables.<logical>` wins.
     */
    public function resolveTableName(string $logicalName): string
    {
        if ($this->app !== null) {
            $override = $this->app->config('database.tables.' . $logicalName);
            if (\is_string($override) && $override !== '') {
                return $override;
            }
        }

        return $logicalName;
    }

    // =========================================================================
    // Public API
    // =========================================================================

    /** Load a module's declaration (schema.php, falling back to schema.json). */
    public function loadSchema(string $modulePath): ?SchemaDefinition
    {
        return $this->loader->load($modulePath);
    }

    /**
     * Boot-time sync: create whatever tables are missing, refresh the registry
     * hash when the declaration changed. Never alters or drops anything.
     *
     * @param string $modulePath Absolute path to the module directory.
     * @return list<string> tables that were created
     */
    public function syncModule(string $modulePath): array
    {
        $schema = $this->loader->load($modulePath);

        if ($schema === null) {
            return [];
        }

        $module = basename(rtrim($modulePath, '/'));
        $hash = $schema->hash();

        $created = [];
        $existing = $this->inspector->existingTables();

        foreach ($schema->tables as $name => $table) {
            if (isset($existing[$name])) {
                continue;
            }

            $sql = $this->compiler->compileOne(
                new SchemaOperation(SchemaOperation::CREATE_TABLE, $name, $table)
            );

            if ($sql === null) {
                continue;
            }

            try {
                $this->dbal->database()->execute($sql);
                $created[] = $name;
                $this->inspector->remember($name);
                $this->logger->info('ModuleSchemaManager: created table `{table}` for module {module}.', [
                    'table' => $name,
                    'module' => $module,
                ]);
            } catch (\Throwable $e) {
                $this->logger->error(
                    'ModuleSchemaManager: failed to create `{table}` for {module}: {message}',
                    ['table' => $name, 'module' => $module, 'message' => $e->getMessage(), 'exception' => $e],
                );
            }
        }

        if (!$this->registry->isSynced($module, $hash)) {
            try {
                $this->registry->put($module, $schema->version, $hash);
            } catch (\Throwable $e) {
                $this->logger->error('ModuleSchemaManager: registry update failed: {message}', [
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }
        }

        return $created;
    }

    /** Compare a module's declaration with the live database. */
    public function diffModule(string $modulePath): ?SchemaDiff
    {
        $schema = $this->loader->load($modulePath);

        if ($schema === null) {
            return null;
        }

        return SchemaDiff::compute($schema, $this->inspector->inspect(array_keys($schema->tables)));
    }

    /**
     * Apply a computed diff.
     *
     * @param bool $force  also run destructive statements (MODIFY/DROP/RENAME)
     * @param bool $dryRun only return the SQL
     * @return list<string> statements that were (or would be) executed
     */
    public function applyDiff(SchemaDiff $diff, bool $force = false, bool $dryRun = false): array
    {
        $operations = $force ? $diff->operations : $diff->safeOperations();
        $statements = $this->compiler->compile($operations);

        if ($dryRun) {
            return $statements;
        }

        $db = $this->dbal->database();

        foreach ($statements as $index => $sql) {
            try {
                $db->execute($sql);
            } catch (\Throwable $e) {
                throw new \RuntimeException(sprintf(
                    'Schema apply failed at statement #%d: %s (SQL: %s)',
                    $index + 1,
                    $e->getMessage(),
                    $sql,
                ), 0, $e);
            }
        }

        return $statements;
    }

    /** Tables owned by a module's declaration that are missing right now. */
    public function missingTables(string $modulePath): array
    {
        $schema = $this->loader->load($modulePath);

        if ($schema === null) {
            return [];
        }

        $existing = $this->inspector->existingTables();

        return array_values(array_filter(
            array_keys($schema->tables),
            static fn (string $name): bool => !isset($existing[$name]),
        ));
    }
}
