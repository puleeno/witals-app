<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Cycle\Database\DatabaseProviderInterface;

/**
 * Tracks which schema declaration (version + hash) was last synced per module.
 * Table: `schema_registry` — pre-existing, unchanged shape.
 */
final class SchemaRegistry
{
    public const TABLE = 'schema_registry';

    /** @var array<string, array>|null memoised rows */
    private ?array $rows = null;

    public function __construct(private readonly DatabaseProviderInterface $dbal)
    {
    }

    public function ensure(): void
    {
        if (isset($this->existingTables()[self::TABLE])) {
            return;
        }

        $this->dbal->database()->execute(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `module` VARCHAR(100) DEFAULT NULL,
                `schema_version` VARCHAR(20) DEFAULT \'1.0.0\',
                `schema_hash` VARCHAR(64) DEFAULT NULL,
                `synced_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_schema_module` (`module`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        unset($this->rows);
        $this->rows = [];
    }

    public function get(string $module): ?array
    {
        $rows = $this->all();

        return $rows[$module] ?? null;
    }

    /** @return array<string, array> */
    public function all(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $this->rows = [];

        try {
            foreach ($this->dbal->database()->select('module', 'schema_version', 'schema_hash')->from(self::TABLE)->fetchAll() as $row) {
                $this->rows[(string) $row['module']] = $row;
            }
        } catch (\Throwable) {
            // Table missing — caller runs ensure() first.
        }

        return $this->rows;
    }

    public function put(string $module, string $version, string $hash): void
    {
        $this->ensure();

        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        $db = $this->dbal->database();

        $existing = $this->get($module);

        if ($existing !== null) {
            $db->update(self::TABLE, [
                'schema_version' => $version,
                'schema_hash'    => $hash,
                'synced_at'      => $now,
            ], ['module' => $module])->run();
        } else {
            $db->insert(self::TABLE)->values([
                'module'         => $module,
                'schema_version' => $version,
                'schema_hash'    => $hash,
                'synced_at'      => $now,
            ])->run();
        }

        $this->rows[$module] = [
            'module'         => $module,
            'schema_version' => $version,
            'schema_hash'    => $hash,
        ];
    }

    /** True when this exact declaration was already synced. */
    public function isSynced(string $module, string $hash): bool
    {
        $row = $this->get($module);

        return $row !== null && ($row['schema_hash'] ?? null) === $hash;
    }

    /** @return array<string, bool> */
    private function existingTables(): array
    {
        $tables = [];

        try {
            foreach ($this->dbal->database()->query('SHOW TABLES') as $row) {
                $name = array_values($row)[0] ?? null;
                if (\is_string($name)) {
                    $tables[$name] = true;
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return $tables;
    }
}
