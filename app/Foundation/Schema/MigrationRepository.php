<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Cycle\Database\DatabaseProviderInterface;

/**
 * Records applied migration files. Table: `schema_migrations`.
 *
 * The file name is the identity (`0001_add_thumb.php`), so zero-padded
 * sequences give a stable chronological order for status/rollback.
 */
final class MigrationRepository
{
    public const TABLE = 'schema_migrations';

    /** @var array<string, array<string, true>>|null memoised applied map */
    private ?array $applied = null;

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
                `module` VARCHAR(100) NOT NULL,
                `migration` VARCHAR(191) NOT NULL,
                `applied_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_schema_migration` (`module`, `migration`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->applied = [];
    }

    /** @return list<string> applied migration file names, in name order */
    public function applied(string $module): array
    {
        $map = $this->map();
        $names = array_keys($map[$module] ?? []);
        sort($names);

        return $names;
    }

    public function isApplied(string $module, string $migration): bool
    {
        return isset($this->map()[$module][$migration]);
    }

    public function record(string $module, string $migration): void
    {
        $this->ensure();

        if ($this->isApplied($module, $migration)) {
            return;
        }

        $this->dbal->database()->insert(self::TABLE)->values([
            'module'     => $module,
            'migration'  => $migration,
            'applied_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ])->run();

        $this->applied[$module][$migration] = true;
    }

    public function forget(string $module, string $migration): void
    {
        $this->ensure();

        $this->dbal->database()->delete(self::TABLE)->where('module', $module)->where('migration', $migration)->run();

        unset($this->applied[$module][$migration]);
    }

    /** @return array<string, array<string, true>> */
    private function map(): array
    {
        if ($this->applied !== null) {
            return $this->applied;
        }

        $this->applied = [];

        try {
            $rows = $this->dbal->database()
                ->select('module', 'migration')
                ->from(self::TABLE)
                ->fetchAll();

            foreach ($rows as $row) {
                $this->applied[(string) $row['module']][(string) $row['migration']] = true;
            }
        } catch (\Throwable) {
            // Table missing — ensure() will create it on first record().
        }

        return $this->applied;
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
