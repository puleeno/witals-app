<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Table declaration used by both `schema.php` and migration `up()/down()`.
 *
 *     $t->id('id_product');
 *     $t->string('name', 191);
 *     $t->int('thu_tu')->default(0);
 *     $t->index(['id_category']);
 *     $t->unique(['slug']);
 */
final class TableDefinition
{
    /** @var array<string, ColumnDefinition> column name => definition */
    public array $columns = [];

    /** @var list<IndexDefinition> */
    public array $indexes = [];

    /** @var list<string> explicit primary key when it is not a single `id` column */
    public array $primary = [];

    public function __construct(public readonly string $name)
    {
    }

    // -------------------------------------------------------------------------
    // Columns
    // -------------------------------------------------------------------------

    public function column(string $name): ColumnDefinition
    {
        if (!isset($this->columns[$name])) {
            $this->columns[$name] = new ColumnDefinition($name);
        }

        return $this->columns[$name];
    }

    public function hasColumn(string $name): bool
    {
        return isset($this->columns[$name]);
    }

    public function id(string $name = 'id'): ColumnDefinition
    {
        return $this->column($name)->id();
    }

    public function bigId(string $name = 'id'): ColumnDefinition
    {
        return $this->column($name)->bigId();
    }

    public function string(string $name, int $size = 255): ColumnDefinition
    {
        return $this->column($name)->string($size);
    }

    public function char(string $name, int $size = 1): ColumnDefinition
    {
        return $this->column($name)->char($size);
    }

    public function int(string $name): ColumnDefinition
    {
        return $this->column($name)->int();
    }

    public function tinyInt(string $name): ColumnDefinition
    {
        return $this->column($name)->tinyInt();
    }

    public function smallInt(string $name): ColumnDefinition
    {
        return $this->column($name)->smallInt();
    }

    public function mediumInt(string $name): ColumnDefinition
    {
        return $this->column($name)->mediumInt();
    }

    public function bigInt(string $name): ColumnDefinition
    {
        return $this->column($name)->bigInt();
    }

    public function bool(string $name): ColumnDefinition
    {
        return $this->column($name)->bool();
    }

    public function text(string $name): ColumnDefinition
    {
        return $this->column($name)->text();
    }

    public function tinyText(string $name): ColumnDefinition
    {
        return $this->column($name)->tinyText();
    }

    public function mediumText(string $name): ColumnDefinition
    {
        return $this->column($name)->mediumText();
    }

    public function longText(string $name): ColumnDefinition
    {
        return $this->column($name)->longText();
    }

    public function float(string $name): ColumnDefinition
    {
        return $this->column($name)->float();
    }

    public function double(string $name): ColumnDefinition
    {
        return $this->column($name)->double();
    }

    public function decimal(string $name, int $precision = 10, int $scale = 0): ColumnDefinition
    {
        return $this->column($name)->decimal($precision, $scale);
    }

    public function date(string $name): ColumnDefinition
    {
        return $this->column($name)->date();
    }

    public function datetime(string $name): ColumnDefinition
    {
        return $this->column($name)->datetime();
    }

    public function time(string $name): ColumnDefinition
    {
        return $this->column($name)->time();
    }

    public function timestamp(string $name): ColumnDefinition
    {
        return $this->column($name)->timestamp();
    }

    public function year(string $name): ColumnDefinition
    {
        return $this->column($name)->year();
    }

    public function json(string $name): ColumnDefinition
    {
        return $this->column($name)->json();
    }

    public function blob(string $name): ColumnDefinition
    {
        return $this->column($name)->blob();
    }

    public function mediumBlob(string $name): ColumnDefinition
    {
        return $this->column($name)->mediumBlob();
    }

    public function longBlob(string $name): ColumnDefinition
    {
        return $this->column($name)->longBlob();
    }

    public function varbinary(string $name, int $size = 255): ColumnDefinition
    {
        return $this->column($name)->varbinary($size);
    }

    /** @param list<string> $values */
    public function enum(string $name, array $values): ColumnDefinition
    {
        return $this->column($name)->enum($values);
    }

    // -------------------------------------------------------------------------
    // Keys
    // -------------------------------------------------------------------------

    /** @param list<string> $columns */
    public function index(array $columns, ?string $name = null): IndexDefinition
    {
        $index = new IndexDefinition(array_values($columns), false, $name);
        $this->indexes[] = $index;

        return $index;
    }

    /** @param list<string> $columns */
    public function unique(array $columns, ?string $name = null): IndexDefinition
    {
        $index = new IndexDefinition(array_values($columns), true, $name);
        $this->indexes[] = $index;

        return $index;
    }

    /** @param list<string> $columns */
    public function primary(array $columns): void
    {
        $this->primary = array_values($columns);
    }

    /**
     * Effective primary key: explicit `primary([...])`, otherwise every column
     * flagged as primary (what `id()` / `bigId()` set).
     *
     * @return list<string>
     */
    public function primaryKeys(): array
    {
        if ($this->primary !== []) {
            return $this->primary;
        }

        $keys = [];
        foreach ($this->columns as $name => $column) {
            if ($column->primary) {
                $keys[] = $name;
            }
        }

        return $keys;
    }
}
