<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Collects schema operations while a migration `up()` / `down()` callback runs.
 *
 *     $m->table('logo')->addColumn('thumb')->string(191)->nullable();
 *     $m->table('logo')->dropColumn('thumb');
 *     $m->createTable('widget', fn (TableDefinition $t) => $t->id());
 *     $m->raw('UPDATE logo SET name = TRIM(name)');
 */
final class SchemaMigrator
{
    /** @var list<SchemaOperation> */
    private array $operations = [];

    /** @var array<string, TableMigrationBuilder> */
    private array $builders = [];

    public function table(string $name): TableMigrationBuilder
    {
        if (!isset($this->builders[$name])) {
            $this->builders[$name] = new TableMigrationBuilder($this, $name);
        }

        return $this->builders[$name];
    }

    /** Declare a brand new table (also usable to re-create a dropped one). */
    public function createTable(string $name, callable $define): TableDefinition
    {
        $table = new TableDefinition($name);
        $define($table);

        $this->push(SchemaOperation::CREATE_TABLE, $name, $table);

        return $table;
    }

    public function dropTable(string $name): void
    {
        $this->push(SchemaOperation::DROP_TABLE, $name, null, true);
    }

    public function renameTable(string $from, string $to): void
    {
        $this->push(SchemaOperation::RENAME_TABLE, $from, $to, true);
    }

    /** Escape hatch for data fixes and SQL the builder cannot express. */
    public function raw(string $sql): void
    {
        $this->push(SchemaOperation::RAW, '', $sql);
    }

    /** @internal Called by TableMigrationBuilder. */
    public function push(
        string $type,
        string $table,
        mixed $payload = null,
        bool $destructive = false,
    ): SchemaOperation {
        $operation = new SchemaOperation($type, $table, $payload, $destructive);
        $this->operations[] = $operation;

        return $operation;
    }

    /** @return list<SchemaOperation> */
    public function operations(): array
    {
        return $this->operations;
    }

    public function isEmpty(): bool
    {
        return $this->operations === [];
    }
}
