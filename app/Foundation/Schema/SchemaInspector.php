<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Cycle\Database\DatabaseProviderInterface;

/**
 * Reads the *live* database structure in a form the diff engine can compare
 * against a declared schema.
 *
 * Uses `SHOW FULL COLUMNS` / `SHOW INDEX` directly (one pair of queries per
 * table) so values are raw MySQL ones — no driver normalisation surprises.
 * Table existence is resolved with a single memoised `SHOW TABLES`.
 */
final class SchemaInspector
{
    /** @var array<string, bool>|null memoised existence map */
    private ?array $existing = null;

    public function __construct(private readonly DatabaseProviderInterface $dbal)
    {
    }

    /** One `SHOW TABLES` for the whole process, reused by every module. */
    public function existingTables(): array
    {
        if ($this->existing !== null) {
            return $this->existing;
        }

        $this->existing = [];

        try {
            foreach ($this->dbal->database()->query('SHOW TABLES') as $row) {
                $name = array_values($row)[0] ?? null;
                if (\is_string($name)) {
                    $this->existing[$name] = true;
                }
            }
        } catch (\Throwable) {
            // No connection / no privileges — report everything as missing so
            // callers fail loudly instead of silently.
        }

        return $this->existing;
    }

    public function tableExists(string $name): bool
    {
        return isset($this->existingTables()[$name]);
    }

    /**
     * Record a table as existing after we created it, so the memoised
     * existence map stays correct within the same process.
     */
    public function remember(string $name): void
    {
        $this->existingTables();
        $this->existing[$name] = true;
    }

    /**
     * Inspect the given tables.
     *
     * @param list<string> $names
     * @return array<string, array{exists: bool, columns: array<string, array>, indexes: array<string, array>, primary: list<string>}>
     */
    public function inspect(array $names): array
    {
        $result = [];
        $existing = $this->existingTables();

        foreach ($names as $name) {
            $result[$name] = isset($existing[$name])
                ? $this->inspectTable($name)
                : ['exists' => false, 'columns' => [], 'indexes' => [], 'primary' => []];
        }

        return $result;
    }

    /**
     * @return array{exists: bool, columns: array<string, array>, indexes: array<string, array>, primary: list<string>}
     */
    public function inspectTable(string $name): array
    {
        $empty = ['exists' => false, 'columns' => [], 'indexes' => [], 'primary' => []];

        if (!$this->tableExists($name)) {
            return $empty;
        }

        $db = $this->dbal->database();
        $identifier = '`' . str_replace('`', '``', $name) . '`';

        $columns = [];
        $primary = [];

        try {
            foreach ($db->query("SHOW FULL COLUMNS FROM {$identifier}") as $row) {
                $spec = $this->parseColumn($row);
                $columns[$spec['name']] = $spec;
            }

            $indexes = [];

            foreach ($db->query("SHOW INDEX FROM {$identifier}") as $row) {
                $keyName = (string) ($row['Key_name'] ?? '');

                if ($keyName === 'PRIMARY') {
                    $primary[(int) ($row['Seq_in_index'] ?? 0)] = (string) ($row['Column_name'] ?? '');
                    continue;
                }

                $unique = (int) ($row['Non_unique'] ?? 1) === 0;
                $key = ($unique ? 'u:' : 'i:') . strtolower($keyName);

                if (!isset($indexes[$key])) {
                    $indexes[$key] = [
                        'unique'  => $unique,
                        'columns' => [],
                        'name'    => $keyName,
                    ];
                }

                $indexes[$key]['columns'][(int) ($row['Seq_in_index'] ?? 0)] = (string) ($row['Column_name'] ?? '');
            }

            foreach ($indexes as &$index) {
                ksort($index['columns']);
                $index['columns'] = array_values($index['columns']);
            }
            unset($index);

            // Re-key by column signature (unique? + columns) — the same identity
            // IndexDefinition::signature() produces, regardless of index names.
            $signatured = [];
            foreach ($indexes as $index) {
                $indexColumns = array_map(
                    static fn (string $column): string => strtolower(trim($column, '` ')),
                    $index['columns'],
                );
                $signatured[($index['unique'] ? 'u:' : 'i:') . implode(',', $indexColumns)] = $index;
            }
            $indexes = $signatured;

            ksort($primary);
            $primary = array_values($primary);
        } catch (\Throwable) {
            return $empty;
        }

        return [
            'exists'   => true,
            'columns'  => $columns,
            'indexes'  => $indexes,
            'primary'  => $primary,
        ];
    }

    /**
     * Turn one `SHOW FULL COLUMNS` row into the canonical column spec.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function parseColumn(array $row): array
    {
        $field = (string) ($row['Field'] ?? '');
        $type = strtolower((string) ($row['Type'] ?? ''));
        $extra = strtolower((string) ($row['Extra'] ?? ''));
        $comment = (string) ($row['Comment'] ?? '');

        $parsed = $this->parseType($type);
        $default = $row['Default'] ?? null;

        return [
            'name'          => $field,
            'type'          => $parsed['type'],
            'size'          => $parsed['size'],
            'precision'     => $parsed['precision'],
            'scale'         => $parsed['scale'],
            'nullable'      => strtolower((string) ($row['Null'] ?? 'no')) === 'yes',
            'has_default'   => $default !== null,
            'default'       => $default === null ? null : ColumnDefinition::normalizeDefault($default),
            'unsigned'      => $parsed['unsigned'],
            'autoincrement' => str_contains($extra, 'auto_increment'),
            'primary'       => false,
            'comment'       => $comment,
            'enum'          => $parsed['enum'],
        ];
    }

    /**
     * Parse `varchar(191)`, `int(11) unsigned`, `decimal(12,2)`,
     * `enum('a','b')`, `tinyint(1)` …
     *
     * @return array{type: string, size: int, precision: int, scale: int, unsigned: bool, enum: list<string>}
     */
    private function parseType(string $type): array
    {
        $result = [
            'type'      => $type,
            'size'      => 0,
            'precision' => 0,
            'scale'     => 0,
            'unsigned'  => false,
            'enum'      => [],
        ];

        if (preg_match('/^([a-z]+)(?:\(([^)]*)\))?\s*(.*)$/', $type, $matches) !== 1) {
            return $result;
        }

        $result['type'] = $matches[1];
        $options = $matches[2] ?? '';
        $attributes = $matches[3] ?? '';

        if ($attributes !== '' && preg_match('/\bunsigned\b/', $attributes) === 1) {
            $result['unsigned'] = true;
        }

        if ($options === '') {
            return $result;
        }

        $parts = array_map('trim', explode(',', $options));

        if (\count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $result['precision'] = (int) $parts[0];
            $result['scale'] = (int) $parts[1];

            return $result;
        }

        if (\count($parts) === 1 && is_numeric($parts[0])) {
            $result['size'] = (int) $parts[0];

            return $result;
        }

        if (\in_array($result['type'], ['enum', 'set'], true)) {
            $result['enum'] = array_map(
                static fn (string $value): string => trim($value, " \t\n\r\0\x0B'\""),
                $parts,
            );
        }

        return $result;
    }
}
