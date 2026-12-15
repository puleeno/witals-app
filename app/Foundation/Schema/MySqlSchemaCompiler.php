<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Compiles schema operations into MySQL DDL.
 *
 * Kept deliberately MySQL-only: the project targets MySQL/MariaDB with
 * utf8mb4, and owning the SQL means `schema:diff --sql` shows *exactly* what
 * `schema:apply` will run.
 */
final class MySqlSchemaCompiler
{
    public function __construct(
        private readonly string $charset = 'utf8mb4',
        private readonly string $collation = 'utf8mb4_unicode_ci',
        private readonly string $engine = 'InnoDB',
    ) {
    }

    /**
     * @param list<SchemaOperation> $operations
     * @return list<string>
     */
    public function compile(array $operations): array
    {
        $statements = [];

        foreach ($operations as $operation) {
            $sql = $this->compileOne($operation);
            if ($sql !== null && $sql !== '') {
                $statements[] = $sql;
            }
        }

        return $statements;
    }

    public function compileOne(SchemaOperation $operation): ?string
    {
        return match ($operation->type) {
            SchemaOperation::CREATE_TABLE => $this->createTable($operation->payload, $operation->table),
            SchemaOperation::DROP_TABLE => $this->dropTable($operation->table),
            SchemaOperation::ADD_COLUMN => $this->addColumn($operation->table, $operation->payload),
            SchemaOperation::CHANGE_COLUMN => $this->changeColumn($operation->table, $operation->payload),
            SchemaOperation::RENAME_COLUMN => $this->renameColumn($operation->table, $operation->payload),
            SchemaOperation::DROP_COLUMN => $this->dropColumn($operation->table, (string) $operation->payload),
            SchemaOperation::ADD_INDEX => $this->addIndex($operation->table, $operation->payload),
            SchemaOperation::DROP_INDEX => $this->dropIndex($operation->table, (string) $operation->payload),
            SchemaOperation::RENAME_TABLE => sprintf(
                'RENAME TABLE %s TO %s',
                $this->identify((string) $operation->table),
                $this->identify((string) $operation->payload),
            ),
            SchemaOperation::RAW => (string) $operation->payload,
            default => null,
        };
    }

    // -------------------------------------------------------------------------
    // Statements
    // -------------------------------------------------------------------------

    private function createTable(TableDefinition $table, string $name): string
    {
        $lines = [];

        foreach ($table->columns as $column) {
            $lines[] = '  ' . $this->columnSql($column);
        }

        $primary = $table->primaryKeys();
        if ($primary !== []) {
            $lines[] = '  PRIMARY KEY (' . implode(', ', array_map([$this, 'identify'], $primary)) . ')';
        }

        foreach ($table->indexes as $index) {
            $lines[] = '  ' . $this->indexSql($table->name, $index);
        }

        return sprintf(
            "CREATE TABLE %s (\n%s\n) ENGINE=%s DEFAULT CHARSET=%s COLLATE=%s",
            $this->identify($name),
            implode(",\n", $lines),
            $this->engine,
            $this->charset,
            $this->collation,
        );
    }

    private function dropTable(string $name): string
    {
        return 'DROP TABLE IF EXISTS ' . $this->identify($name);
    }

    private function addColumn(string $table, ColumnDefinition $column): string
    {
        $sql = sprintf(
            'ALTER TABLE %s ADD COLUMN %s',
            $this->identify($table),
            $this->columnSql($column),
        );

        if ($column->after !== null && $column->after !== '') {
            $sql .= ' AFTER ' . $this->identify($column->after);
        }

        return $sql;
    }

    private function changeColumn(string $table, ColumnDefinition $column): string
    {
        return sprintf(
            'ALTER TABLE %s MODIFY COLUMN %s',
            $this->identify($table),
            $this->columnSql($column),
        );
    }

    private function renameColumn(string $table, array $payload): string
    {
        /** @var ColumnDefinition $column */
        $column = $payload['column'];
        $from = $payload['from'];

        return sprintf(
            'ALTER TABLE %s CHANGE %s %s',
            $this->identify($table),
            $this->identify($from),
            $this->columnSql($column),
        );
    }

    private function dropColumn(string $table, string $column): string
    {
        return sprintf('ALTER TABLE %s DROP COLUMN %s', $this->identify($table), $this->identify($column));
    }

    private function addIndex(string $table, IndexDefinition $index): string
    {
        return sprintf(
            'ALTER TABLE %s ADD %s',
            $this->identify($table),
            $this->indexSql($table, $index, includeName: true),
        );
    }

    private function dropIndex(string $table, string $name): string
    {
        return sprintf('ALTER TABLE %s DROP INDEX %s', $this->identify($table), $this->identify($name));
    }

    // -------------------------------------------------------------------------
    // Fragments
    // -------------------------------------------------------------------------

    public function columnSql(ColumnDefinition $column): string
    {
        $sql = $this->identify($column->name) . ' ' . $this->typeSql($column);

        if ($column->unsigned && ColumnDefinition::isIntegerType($column->type)) {
            $sql .= ' UNSIGNED';
        }

        $sql .= $column->nullable ? ' NULL' : ' NOT NULL';

        if ($column->hasDefault && $column->default !== null && !ColumnDefinition::forbidsDefault($column->type)) {
            $sql .= ' DEFAULT ' . $this->defaultSql($column);
        }

        if ($column->autoIncrement) {
            $sql .= ' AUTO_INCREMENT';
        }

        if ($column->comment !== '') {
            $sql .= ' COMMENT ' . $this->quote($column->comment);
        }

        return $sql;
    }

    public function typeSql(ColumnDefinition $column): string
    {
        $size = $column->size;

        return match ($column->type) {
            'int' => 'INT',
            'tinyint' => $size === 1 ? 'TINYINT(1)' : 'TINYINT',
            'smallint' => 'SMALLINT',
            'mediumint' => 'MEDIUMINT',
            'bigint' => 'BIGINT',
            'varchar' => 'VARCHAR(' . ($size > 0 ? $size : 255) . ')',
            'char' => 'CHAR(' . ($size > 0 ? $size : 1) . ')',
            'varbinary' => 'VARBINARY(' . ($size > 0 ? $size : 255) . ')',
            'decimal' => 'DECIMAL(' . ($column->precision > 0 ? $column->precision : 10) . ',' . ($column->scale > 0 ? $column->scale : 0) . ')',
            'enum' => 'ENUM(' . implode(', ', array_map([$this, 'quote'], $column->enumValues)) . ')',
            'set' => 'SET(' . implode(', ', array_map([$this, 'quote'], $column->enumValues)) . ')',
            'float' => 'FLOAT',
            'double' => 'DOUBLE',
            'date' => 'DATE',
            'datetime' => 'DATETIME',
            'time' => 'TIME',
            'timestamp' => 'TIMESTAMP',
            'year' => 'YEAR',
            'json' => 'JSON',
            'text' => 'TEXT',
            'tinytext' => 'TINYTEXT',
            'mediumtext' => 'MEDIUMTEXT',
            'longtext' => 'LONGTEXT',
            'blob' => 'BLOB',
            'tinyblob' => 'TINYBLOB',
            'mediumblob' => 'MEDIUMBLOB',
            'longblob' => 'LONGBLOB',
            'binary' => 'BLOB',
            default => strtoupper($column->type),
        };
    }

    private function defaultSql(ColumnDefinition $column): string
    {
        $value = $column->default;

        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (\is_int($value) || \is_float($value)) {
            return (string) $value;
        }

        $value = (string) $value;

        if (preg_match('/^current_timestamp(\(\d*\))?$/i', $value) === 1) {
            return 'CURRENT_TIMESTAMP';
        }

        // Numeric literals stay unquoted so `int` defaults keep working.
        if (ColumnDefinition::isIntegerType($column->type) && is_numeric($value)) {
            return $value;
        }

        if (($column->type === 'float' || $column->type === 'double' || $column->type === 'decimal') && is_numeric($value)) {
            return $value;
        }

        return $this->quote($value);
    }

    private function indexSql(string $table, IndexDefinition $index, bool $includeName = true): string
    {
        $columns = implode(', ', array_map([$this, 'identify'], $index->columns));
        $name = $this->identify($index->nameFor($table));
        $unique = $index->unique ? 'UNIQUE ' : '';

        return $includeName
            ? sprintf('%sKEY %s (%s)', $unique, $name, $columns)
            : sprintf('%sKEY (%s)', $unique, $columns);
    }

    private function identify(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    private function quote(string $value): string
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
    }
}
