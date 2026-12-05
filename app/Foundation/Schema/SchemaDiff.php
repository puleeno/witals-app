<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Difference between a module's declared schema and the live database.
 *
 * Operations are split by severity:
 *   - safe:        CREATE TABLE, ADD COLUMN, ADD INDEX  → applied by default
 *   - destructive: MODIFY COLUMN / renames / drops      → require --force
 *
 * Columns and indexes that exist in the DB but are *not* declared are reported
 * as info only and never dropped: legacy tables are intentionally partial, so
 * removals only ever happen through an explicit migration `down()/up()`.
 */
final class SchemaDiff
{
    /** @var list<SchemaOperation> */
    public array $operations = [];

    /** @var list<string> human readable notes (undeclared columns/indexes/…) */
    public array $info = [];

    /** @var array<string, list<string>> table => reasons (for the report) */
    public array $reasons = [];

    public function add(SchemaOperation $operation, string $reason): void
    {
        $operation->reason = $reason;
        $this->operations[] = $operation;
        $this->reasons[$operation->table][] = $reason;
    }

    public function note(string $message): void
    {
        $this->info[] = $message;
    }

    /** @return list<SchemaOperation> */
    public function safeOperations(): array
    {
        return array_values(array_filter(
            $this->operations,
            static fn (SchemaOperation $op): bool => !$op->destructive,
        ));
    }

    /** @return list<SchemaOperation> */
    public function destructiveOperations(): array
    {
        return array_values(array_filter(
            $this->operations,
            static fn (SchemaOperation $op): bool => $op->destructive,
        ));
    }

    public function isEmpty(): bool
    {
        return $this->operations === [];
    }

    public function countSafe(): int
    {
        return \count($this->safeOperations());
    }

    public function countDestructive(): int
    {
        return \count($this->destructiveOperations());
    }

    /**
     * Compare a declared schema against inspected live state.
     *
     * @param array<string, array{exists: bool, columns: array<string, array>, indexes: array<string, array>, primary: list<string>}> $live
     */
    public static function compute(SchemaDefinition $schema, array $live): self
    {
        $diff = new self();

        foreach ($schema->tables as $tableName => $table) {
            $state = $live[$tableName] ?? ['exists' => false, 'columns' => [], 'indexes' => [], 'primary' => []];

            if (!$state['exists']) {
                $diff->add(
                    new SchemaOperation(SchemaOperation::CREATE_TABLE, $tableName, $table),
                    sprintf('bảng `%s` chưa tồn tại (%d cột)', $tableName, \count($table->columns)),
                );
                continue;
            }

            foreach ($table->columns as $column) {
                $spec = $column->toSpec();
                $liveColumn = $state['columns'][$column->name] ?? null;

                if ($liveColumn === null) {
                    $after = $column->after ?? $diff->previousColumn($table, $column->name);
                    $column->after = $after !== null && isset($state['columns'][$after]) ? $after : null;

                    $diff->add(
                        new SchemaOperation(SchemaOperation::ADD_COLUMN, $tableName, $column),
                        sprintf('cột `%s`.`%s` thiếu → %s', $tableName, $column->name, $spec['type']),
                    );
                    continue;
                }

                $reason = self::columnDrift($spec, $liveColumn);

                if ($reason !== null) {
                    $diff->add(
                        new SchemaOperation(SchemaOperation::CHANGE_COLUMN, $tableName, $column, true),
                        sprintf('cột `%s`.`%s` lệch: %s', $tableName, $column->name, $reason),
                    );
                }
            }

            foreach ($table->indexes as $index) {
                $signature = $index->signature();

                if (!isset($state['indexes'][$signature])) {
                    $diff->add(
                        new SchemaOperation(SchemaOperation::ADD_INDEX, $tableName, $index),
                        sprintf(
                            'thiếu index %s(%s)',
                            $index->unique ? 'UNIQUE ' : '',
                            implode(', ', $index->columns),
                        ),
                    );
                }
            }

            foreach ($state['columns'] as $name => $_) {
                if (!$table->hasColumn((string) $name)) {
                    $diff->note(sprintf('`%s`.`%s`: cột có trong DB nhưng không khai báo (bỏ qua)', $tableName, $name));
                }
            }

            foreach ($state['indexes'] as $index) {
                $declared = array_filter(
                    $table->indexes,
                    static fn (IndexDefinition $i): bool => $i->signature() === self::signatureOf($index),
                );

                if ($declared === []) {
                    $diff->note(sprintf(
                        '`%s`: index `%s` (%s) không khai báo (bỏ qua)',
                        $tableName,
                        $index['name'],
                        implode(', ', $index['columns']),
                    ));
                }
            }
        }

        return $diff;
    }

    /** Why a declared column differs from the live one (null = identical). */
    public static function columnDrift(array $desired, array $live): ?string
    {
        $type = $desired['type'];

        if ($desired['type'] !== $live['type']) {
            return sprintf('type %s → %s', $live['type'], $desired['type']);
        }

        // Display widths of integer types are deprecated in MySQL 8 and are not
        // reported consistently — never treat them as drift.
        if (!ColumnDefinition::isIntegerType($type)) {
            if ($type === 'enum') {
                $declared = implode(',', $desired['enum']);
                $actual = implode(',', $live['enum']);
                if (strcasecmp($declared, $actual) !== 0) {
                    return sprintf('enum [%s] → [%s]', $actual, $declared);
                }
            } elseif ($type === 'decimal') {
                if ($desired['precision'] !== $live['precision'] || $desired['scale'] !== $live['scale']) {
                    return sprintf(
                        'decimal(%d,%d) → decimal(%d,%d)',
                        $live['precision'],
                        $live['scale'],
                        $desired['precision'],
                        $desired['scale'],
                    );
                }
            } elseif ($desired['size'] !== $live['size'] && $live['size'] > 0) {
                return sprintf('size %d → %d', $live['size'], $desired['size']);
            }
        }

        if ($desired['unsigned'] !== $live['unsigned']) {
            return $live['unsigned'] ? 'unsigned → signed' : 'signed → unsigned';
        }

        if ($desired['nullable'] !== $live['nullable']) {
            return $live['nullable'] ? 'NULL → NOT NULL' : 'NOT NULL → NULL';
        }

        if ($desired['autoincrement'] !== $live['autoincrement']) {
            return $live['autoincrement'] ? 'AUTO_INCREMENT bị mất' : 'thiếu AUTO_INCREMENT';
        }

        if ($desired['has_default']) {
            if (!$live['has_default']) {
                return sprintf('thiếu DEFAULT %s', $desired['default']);
            }

            if ((string) $live['default'] !== (string) $desired['default']) {
                return sprintf('DEFAULT %s → %s', $live['default'], $desired['default']);
            }
        }

        if ($desired['comment'] !== '' && $desired['comment'] !== $live['comment']) {
            return sprintf('comment "%s" → "%s"', $live['comment'], $desired['comment']);
        }

        return null;
    }

    /** Signature of a *live* index row (same shape as IndexDefinition::signature). */
    private static function signatureOf(array $liveIndex): string
    {
        $columns = array_map(
            static fn (string $column): string => strtolower(trim($column, '` ')),
            $liveIndex['columns'],
        );

        return ($liveIndex['unique'] ? 'u' : 'i') . ':' . implode(',', $columns);
    }

    /** Column declared immediately before `$name` — used for `AFTER` placement. */
    private function previousColumn(TableDefinition $table, string $name): ?string
    {
        $previous = null;

        foreach ($table->columns as $column) {
            if ($column->name === $name) {
                return $previous;
            }
            $previous = $column->name;
        }

        return null;
    }
}
