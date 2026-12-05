<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Table-scoped builder handed to migration callbacks:
 *
 *     $m->table('logo')->addColumn('thumb')->string(191)->nullable();
 *     $m->table('logo')->dropColumn('thumb');
 *     $m->table('logo')->addIndex(['thumb']);
 */
final class TableMigrationBuilder
{
    public function __construct(
        private readonly SchemaMigrator $migrator,
        private readonly string $table,
    ) {
    }

    /**
     * Add a column. The returned definition stays attached to the operation,
     * so every fluent modifier applied afterwards is part of the migration.
     */
    public function addColumn(string $name): ColumnDefinition
    {
        $column = new ColumnDefinition($name);
        $this->migrator->push(SchemaOperation::ADD_COLUMN, $this->table, $column);

        return $column;
    }

    /** Modify an existing column — full definition is re-emitted. */
    public function changeColumn(string $name): ColumnDefinition
    {
        $column = new ColumnDefinition($name);
        $this->migrator->push(SchemaOperation::CHANGE_COLUMN, $this->table, $column, true);

        return $column;
    }

    /** Rename an existing column, optionally adjusting its definition. */
    public function renameColumn(string $from, string $to): ColumnDefinition
    {
        $column = new ColumnDefinition($to);
        $column->renameFrom = $from;
        $this->migrator->push(SchemaOperation::RENAME_COLUMN, $this->table, $column, true);

        return $column;
    }

    public function dropColumn(string $name): void
    {
        $this->migrator->push(SchemaOperation::DROP_COLUMN, $this->table, $name, true);
    }

    /** @param list<string> $columns */
    public function addIndex(array $columns, ?string $name = null, bool $unique = false): IndexDefinition
    {
        $index = new IndexDefinition(array_values($columns), $unique, $name);
        $this->migrator->push(SchemaOperation::ADD_INDEX, $this->table, $index);

        return $index;
    }

    /** @param list<string> $columns */
    public function addUniqueIndex(array $columns, ?string $name = null): IndexDefinition
    {
        return $this->addIndex($columns, $name, true);
    }

    public function dropIndex(string $name): void
    {
        $this->migrator->push(SchemaOperation::DROP_INDEX, $this->table, $name, true);
    }

    public function raw(string $sql): void
    {
        $this->migrator->raw($sql);
    }
}
