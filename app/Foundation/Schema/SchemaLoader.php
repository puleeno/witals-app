<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Psr\Log\LoggerInterface;

/**
 * Loads a module's declared schema.
 *
 *   1. modules/<name>/schema.php  — PHP fluent DSL (preferred)
 *   2. modules/<name>/schema.json — legacy declarative format (still supported)
 *
 * Both produce the same SchemaDefinition, so the diff engine, the hash and the
 * boot-time table creation behave identically for old and new modules.
 */
final class SchemaLoader
{
    public function __construct(
        private readonly ?\App\Foundation\Application $app = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function supports(string $modulePath): bool
    {
        return file_exists($this->phpFile($modulePath)) || file_exists($this->jsonFile($modulePath));
    }

    public function load(string $modulePath): ?SchemaDefinition
    {
        $modulePath = rtrim($modulePath, '/');
        $php = $this->phpFile($modulePath);

        if (file_exists($php)) {
            return $this->loadPhp($php, basename($modulePath));
        }

        $json = $this->jsonFile($modulePath);

        if (file_exists($json)) {
            return $this->loadJson($json, basename($modulePath));
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // schema.php
    // -------------------------------------------------------------------------

    private function loadPhp(string $file, string $module): ?SchemaDefinition
    {
        try {
            $schema = require $file;
        } catch (\Throwable $e) {
            $this->logger?->error('SchemaLoader: failed to load {file}: {message}', [
                'file' => $file,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return null;
        }

        if (!$schema instanceof SchemaDefinition) {
            $this->logger?->error('SchemaLoader: {file} must return a Schema instance.', [
                'file' => $file,
            ]);

            return null;
        }

        return $schema;
    }

    // -------------------------------------------------------------------------
    // Legacy schema.json
    // -------------------------------------------------------------------------

    private function loadJson(string $file, string $module): ?SchemaDefinition
    {
        $raw = file_get_contents($file);

        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);

        if (!\is_array($data)) {
            $this->logger?->error('SchemaLoader: invalid JSON in {file}: {error}', [
                'file' => $file,
                'error' => json_last_error_msg(),
            ]);

            return null;
        }

        $schema = new SchemaDefinition($module, (string) ($data['version'] ?? '1.0.0'));
        $tables = $data['tables'] ?? [];

        if (!\is_array($tables)) {
            return $schema;
        }

        foreach ($tables as $key => $tableDef) {
            // `{ "tables": { "product": "product" } }` is an alias map — string
            // values carry no structure (this used to crash the sync).
            if (!\is_array($tableDef)) {
                continue;
            }

            $name = $tableDef['name'] ?? (\is_string($key) ? $key : null);

            if (!\is_string($name) || $name === '') {
                continue;
            }

            $table = $schema->getTable($this->resolveTableName($name));

            foreach (($tableDef['columns'] ?? []) as $columnDef) {
                if (\is_array($columnDef)) {
                    $this->applyJsonColumn($table, $columnDef);
                }
            }

            foreach (($tableDef['indexes'] ?? []) as $indexDef) {
                if (!\is_array($indexDef) || empty($indexDef['columns'])) {
                    continue;
                }

                $columns = array_values((array) $indexDef['columns']);
                $unique = (bool) ($indexDef['unique'] ?? false);
                $indexName = isset($indexDef['name']) ? (string) $indexDef['name'] : null;

                $unique ? $table->unique($columns, $indexName) : $table->index($columns, $indexName);
            }

            // Foreign keys are intentionally not part of the diff yet: they are
            // declared explicitly through a migration when needed.
        }

        return $schema;
    }

    private function applyJsonColumn(TableDefinition $table, array $def): void
    {
        $name = $def['name'] ?? null;

        if (!\is_string($name) || $name === '') {
            return;
        }

        $column = $table->column($name);
        $type = strtolower((string) ($def['type'] ?? 'string'));

        switch ($type) {
            case 'primary':
                $column->id();
                break;

            case 'bigprimary':
                $column->bigId();
                break;

            case 'integer':
            case 'int':
                $column->int();
                break;

            case 'tinyint':
                $column->tinyInt();
                break;

            case 'smallint':
                $column->smallInt();
                break;

            case 'mediumint':
                $column->mediumInt();
                break;

            case 'bigint':
                $column->bigInt();
                break;

            case 'string':
                $column->string((int) ($def['size'] ?? $def['length'] ?? 255));
                break;

            case 'char':
                $column->char((int) ($def['size'] ?? $def['length'] ?? 1));
                break;

            case 'text':
                $column->text();
                break;

            case 'tinytext':
                $column->tinyText();
                break;

            case 'mediumtext':
                $column->mediumText();
                break;

            case 'longtext':
                $column->longText();
                break;

            case 'bool':
            case 'boolean':
                $column->bool();
                break;

            case 'float':
                $column->float();
                break;

            case 'double':
                $column->double();
                break;

            case 'decimal':
                $column->decimal((int) ($def['precision'] ?? 10), (int) ($def['scale'] ?? 0));
                break;

            case 'date':
                $column->date();
                break;

            case 'datetime':
                $column->datetime();
                break;

            case 'time':
                $column->time();
                break;

            case 'timestamp':
                $column->timestamp();
                break;

            case 'year':
                $column->year();
                break;

            case 'json':
                $column->json();
                break;

            case 'enum':
                $column->enum(array_values((array) ($def['values'] ?? $def['enum'] ?? [])));
                break;

            default:
                $column->type($type);
                if (isset($def['size'])) {
                    $column->size = (int) $def['size'];
                }
                if (isset($def['precision'])) {
                    $column->precision = (int) $def['precision'];
                }
                if (isset($def['scale'])) {
                    $column->scale = (int) $def['scale'];
                }
                break;
        }

        if (\array_key_exists('nullable', $def)) {
            $column->nullable((bool) $def['nullable']);
        }

        if (\array_key_exists('default', $def) && $def['default'] !== null) {
            $column->default($def['default']);
        }

        if (!empty($def['unsigned'])) {
            $column->unsigned();
        }

        if (!empty($def['auto_increment'])) {
            $column->autoIncrement();
        }

        if (!empty($def['primary'])) {
            $column->primary();
        }

        if (!empty($def['comment'])) {
            $column->comment((string) $def['comment']);
        }

        if (!empty($def['after'])) {
            $column->after((string) $def['after']);
        }
    }

    /** Config override `database.tables.<logical>` wins over the declared name. */
    private function resolveTableName(string $logicalName): string
    {
        $override = $this->app?->config('database.tables.' . $logicalName);

        if (\is_string($override) && $override !== '') {
            return $override;
        }

        return $logicalName;
    }

    private function phpFile(string $modulePath): string
    {
        return $modulePath . '/schema.php';
    }

    private function jsonFile(string $modulePath): string
    {
        return $modulePath . '/schema.json';
    }
}
