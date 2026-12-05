<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Cycle\Database\DatabaseProviderInterface;
use Psr\Log\LoggerInterface;

/**
 * Discovers, runs and rolls back a module's migrations.
 *
 * modules/<name>/migrations/0001_description.php returns a Migration.
 * Zero-padded prefixes define the order; `schema_migrations` records what ran.
 */
final class MigrationRunner
{
    private const MIGRATIONS_DIR = 'migrations';

    public function __construct(
        private readonly DatabaseProviderInterface $dbal,
        private readonly MySqlSchemaCompiler $compiler,
        private readonly MigrationRepository $repository,
        private readonly LoggerInterface $logger,
    ) {
    }

    // -------------------------------------------------------------------------
    // Discovery
    // -------------------------------------------------------------------------

    /**
     * @return array<string, Migration> file name => migration, sorted by name
     */
    public function discover(string $modulePath): array
    {
        $dir = rtrim($modulePath, '/') . '/' . self::MIGRATIONS_DIR;

        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . '/*.php') ?: [];
        sort($files);

        $migrations = [];

        foreach ($files as $file) {
            $key = basename($file);

            try {
                $migration = require $file;
            } catch (\Throwable $e) {
                $this->logger->error('MigrationRunner: cannot load {file}: {message}', [
                    'file' => $file,
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);
                continue;
            }

            if ($migration instanceof Migration) {
                $migrations[$key] = $migration;
            }
        }

        return $migrations;
    }

    /**
     * @param array<string, Migration> $migrations
     * @return array<string, Migration> still to run, in order
     */
    public function pending(string $module, array $migrations): array
    {
        $applied = array_flip($this->repository->applied($module));

        return array_filter(
            $migrations,
            static fn (Migration $_, string $key): bool => !isset($applied[$key]),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    // -------------------------------------------------------------------------
    // Execute
    // -------------------------------------------------------------------------

    /**
     * Run pending migrations (oldest first).
     *
     * @param array<string, Migration> $migrations
     * @return list<array{name: string, description: string, statements: list<string>}>
     */
    public function migrate(
        string $module,
        array $migrations,
        bool $dryRun = false,
        ?int $steps = null,
    ): array {
        $pending = $this->pending($module, $migrations);

        if ($steps !== null) {
            $pending = array_slice($pending, 0, max(0, $steps), true);
        }

        $executed = [];
        $db = $this->dbal->database();

        foreach ($pending as $name => $migration) {
            $statements = $this->build($migration, 'up', $db);

            if (!$dryRun) {
                $this->runStatements($statements, sprintf('%s [%s]', $module, $name));
                $this->repository->record($module, $name);
            }

            $executed[] = [
                'name'        => $name,
                'description' => $migration->description,
                'statements'  => $statements,
            ];
        }

        return $executed;
    }

    /**
     * Roll back the most recently applied migrations (newest first).
     *
     * @param array<string, Migration> $migrations
     * @return list<array{name: string, description: string, statements: list<string>}>
     */
    public function rollback(
        string $module,
        array $migrations,
        int $steps = 1,
        bool $dryRun = false,
    ): array {
        $applied = array_reverse($this->repository->applied($module));
        $targets = array_slice($applied, 0, max(1, $steps));
        $db = $this->dbal->database();
        $executed = [];

        foreach ($targets as $name) {
            $migration = $migrations[$name] ?? null;

            if ($migration === null) {
                throw new \RuntimeException(
                    "Cannot roll back '{$module}/{$name}': the migration file is missing."
                );
            }

            if (!$migration->hasDown()) {
                throw new \RuntimeException(
                    "Migration '{$module}/{$name}' has no down() callback — rollback impossible."
                );
            }

            $statements = $this->build($migration, 'down', $db);

            if (!$dryRun) {
                $this->runStatements($statements, sprintf('%s [%s] DOWN', $module, $name));
                $this->repository->forget($module, $name);
            }

            $executed[] = [
                'name'        => $name,
                'description' => $migration->description,
                'statements'  => $statements,
            ];
        }

        return $executed;
    }

    /** @return list<string> SQL produced by one direction of a migration */
    private function build(Migration $migration, string $direction, $db): array
    {
        $migrator = new SchemaMigrator();

        $direction === 'up'
            ? $migration->runUp($migrator, $db)
            : $migration->runDown($migrator, $db);

        return $this->compiler->compile($migrator->operations());
    }

    /**
     * @param list<string> $statements
     */
    private function runStatements(array $statements, string $label): void
    {
        $db = $this->dbal->database();

        foreach ($statements as $index => $sql) {
            try {
                $db->execute($sql);
            } catch (\Throwable $e) {
                throw new \RuntimeException(sprintf(
                    'Migration %s failed at statement #%d: %s (SQL: %s)',
                    $label,
                    $index + 1,
                    $e->getMessage(),
                    $sql,
                ), 0, $e);
            }
        }
    }
}
