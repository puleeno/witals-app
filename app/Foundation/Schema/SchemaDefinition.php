<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * A module's declared database structure.
 *
 * modules/product/schema.php:
 *
 *     return Schema::make('product')
 *         ->version('1.1.0')
 *         ->table('product', function (TableDefinition $t): void {
 *             $t->id('id_product');
 *             $t->string('name', 191);
 *             $t->int('id_category')->default(0);
 *             $t->index(['id_category']);
 *         });
 */
final class SchemaDefinition
{
    /** @var array<string, TableDefinition> table name => definition */
    public array $tables = [];

    public function __construct(
        public readonly string $module,
        public string $version = '1.0.0',
    ) {
    }

    public function version(string $version): self
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Declare (and optionally define) a table. Returns $this so the whole
     * declaration can be returned from schema.php in one chain.
     */
    public function table(string $name, ?callable $define = null): self
    {
        if (!isset($this->tables[$name])) {
            $this->tables[$name] = new TableDefinition($name);
        }

        if ($define !== null) {
            $define($this->tables[$name]);
        }

        return $this;
    }

    /** Fetch (creating on demand) the table definition itself. */
    public function getTable(string $name): TableDefinition
    {
        if (!isset($this->tables[$name])) {
            $this->tables[$name] = new TableDefinition($name);
        }

        return $this->tables[$name];
    }

    /** Canonical representation — basis for the schema hash. */
    public function toArray(): array
    {
        $tables = [];
        foreach ($this->tables as $name => $table) {
            $tables[$name] = [
                'columns' => array_map(
                    static fn (ColumnDefinition $column): array => $column->toSpec(),
                    array_values($table->columns),
                ),
                'indexes' => array_map(
                    static fn (IndexDefinition $index): array => $index->toArray(),
                    $table->indexes,
                ),
                'primary' => $table->primaryKeys(),
            ];
        }
        ksort($tables);

        return [
            'module'  => $this->module,
            'version' => $this->version,
            'tables'  => $tables,
        ];
    }

    public function hash(): string
    {
        return hash(
            'sha256',
            json_encode($this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
        );
    }
}
