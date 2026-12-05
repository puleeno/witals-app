<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Column definition — building block shared by a module's `schema.php`
 * and its migration `up()` / `down()` callbacks.
 *
 * Declarative (schema.php):
 *     $t->string('name', 191)->nullable();
 *     $t->int('thu_tu')->default(0);
 *
 * Migration:
 *     $m->table('logo')->addColumn('thumb')->string(191)->nullable();
 */
final class ColumnDefinition
{
    /** Native column type: varchar, int, tinyint, datetime, ... */
    public string $type = 'varchar';

    /** Length for varchar/char/varbinary, display width (ignored when comparing ints). */
    public int $size = 0;

    public int $precision = 0;
    public int $scale = 0;

    public bool $nullable = false;
    public bool $hasDefault = false;
    public mixed $default = null;
    public bool $unsigned = false;
    public bool $autoIncrement = false;
    public bool $primary = false;
    public string $comment = '';

    /** Optional `AFTER <column>` placement for MySQL ALTERs. */
    public ?string $after = null;

    /** Set when a migration renames an existing column. */
    public ?string $renameFrom = null;

    /** @var list<string> */
    public array $enumValues = [];

    public function __construct(public readonly string $name)
    {
    }

    // -------------------------------------------------------------------------
    // Types
    // -------------------------------------------------------------------------

    /** Force a raw/native type (used by the legacy schema.json loader). */
    public function type(string $type): self
    {
        $this->type = strtolower($type);

        return $this;
    }

    public function string(int $size = 255): self
    {
        $this->type = 'varchar';
        $this->size = $size;

        return $this;
    }

    public function char(int $size = 1): self
    {
        $this->type = 'char';
        $this->size = $size;

        return $this;
    }

    public function int(): self
    {
        return $this->integerType('int');
    }

    public function tinyInt(): self
    {
        return $this->integerType('tinyint');
    }

    public function smallInt(): self
    {
        return $this->integerType('smallint');
    }

    public function mediumInt(): self
    {
        return $this->integerType('mediumint');
    }

    public function bigInt(): self
    {
        return $this->integerType('bigint');
    }

    public function bool(): self
    {
        $this->type = 'tinyint';
        $this->size = 1;

        return $this;
    }

    public function text(): self
    {
        return $this->textType('text');
    }

    public function tinyText(): self
    {
        return $this->textType('tinytext');
    }

    public function mediumText(): self
    {
        return $this->textType('mediumtext');
    }

    public function longText(): self
    {
        return $this->textType('longtext');
    }

    public function float(): self
    {
        $this->type = 'float';
        $this->size = 0;

        return $this;
    }

    public function double(): self
    {
        $this->type = 'double';
        $this->size = 0;

        return $this;
    }

    public function decimal(int $precision = 10, int $scale = 0): self
    {
        $this->type = 'decimal';
        $this->precision = $precision;
        $this->scale = $scale;
        $this->size = 0;

        return $this;
    }

    public function date(): self
    {
        return $this->dateType('date');
    }

    public function datetime(): self
    {
        return $this->dateType('datetime');
    }

    public function time(): self
    {
        return $this->dateType('time');
    }

    public function timestamp(): self
    {
        return $this->dateType('timestamp');
    }

    public function year(): self
    {
        return $this->dateType('year');
    }

    public function json(): self
    {
        $this->type = 'json';
        $this->size = 0;

        return $this;
    }

    public function blob(): self
    {
        return $this->binaryType('blob');
    }

    public function mediumBlob(): self
    {
        return $this->binaryType('mediumblob');
    }

    public function longBlob(): self
    {
        return $this->binaryType('longblob');
    }

    public function varbinary(int $size = 255): self
    {
        $this->type = 'varbinary';
        $this->size = $size;

        return $this;
    }

    /** @param list<string> $values */
    public function enum(array $values): self
    {
        $this->type = 'enum';
        $this->enumValues = array_values($values);
        $this->size = 0;

        return $this;
    }

    /** `id` column: INT AUTO_INCREMENT PRIMARY KEY. */
    public function id(): self
    {
        $this->integerType('int');
        $this->autoIncrement = true;
        $this->primary = true;
        $this->nullable = false;

        return $this;
    }

    /** `bigId` column: BIGINT AUTO_INCREMENT PRIMARY KEY. */
    public function bigId(): self
    {
        $this->integerType('bigint');
        $this->autoIncrement = true;
        $this->primary = true;
        $this->nullable = false;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Modifiers
    // -------------------------------------------------------------------------

    public function nullable(bool $nullable = true): self
    {
        $this->nullable = $nullable;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->hasDefault = true;
        $this->default = $value;

        return $this;
    }

    public function unsigned(bool $unsigned = true): self
    {
        $this->unsigned = $unsigned;

        return $this;
    }

    public function autoIncrement(bool $autoIncrement = true): self
    {
        $this->autoIncrement = $autoIncrement;

        return $this;
    }

    public function primary(bool $primary = true): self
    {
        $this->primary = $primary;

        return $this;
    }

    public function comment(string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    /** Place the column after an existing one when altering a live table. */
    public function after(?string $column): self
    {
        $this->after = $column;

        return $this;
    }

    public function renameFrom(string $column): self
    {
        $this->renameFrom = $column;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Normalisation
    // -------------------------------------------------------------------------

    /** Map DSL/legacy type aliases onto the native MySQL type. */
    public static function normalizeType(string $type): string
    {
        return match (strtolower($type)) {
            'id', 'primary', 'integer', 'int' => 'int',
            'bigid', 'bigprimary', 'serial' => 'bigint',
            'smallprimary' => 'smallint',
            'tinysmallprimary' => 'tinyint',
            'boolean', 'bool' => 'tinyint',
            'string' => 'varchar',
            'real' => 'double',
            default => strtolower($type),
        };
    }

    /** Types that cannot hold a literal DEFAULT in MySQL. */
    public static function forbidsDefault(string $type): bool
    {
        return \in_array(
            self::normalizeType($type),
            ['text', 'tinytext', 'mediumtext', 'longtext', 'blob', 'tinyblob', 'mediumblob', 'longblob', 'json'],
            true,
        );
    }

    public static function isIntegerType(string $type): bool
    {
        return \in_array(self::normalizeType($type), ['int', 'tinyint', 'smallint', 'mediumint', 'bigint'], true);
    }

    /** Canonical array form used by the diff engine and the schema hash. */
    public function toSpec(): array
    {
        $type = self::normalizeType($this->type);
        $hasDefault = $this->hasDefault
            && $this->default !== null
            && !self::forbidsDefault($type);

        return [
            'name'         => $this->name,
            'type'         => $type,
            'size'         => $this->size,
            'precision'    => $this->precision,
            'scale'        => $this->scale,
            'nullable'     => $this->nullable,
            'has_default'  => $hasDefault,
            'default'      => $hasDefault ? self::normalizeDefault($this->default) : null,
            'unsigned'     => $this->unsigned,
            'autoincrement'=> $this->autoIncrement,
            'primary'      => $this->primary,
            'comment'      => $this->comment,
            'enum'         => $this->enumValues,
        ];
    }

    /** Defaults are compared as strings on both sides of the diff. */
    public static function normalizeDefault(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }

    /** Human readable form, e.g. `VARCHAR(191) NULL DEFAULT 'x'`. */
    public function describe(): string
    {
        $spec = $this->toSpec();
        $sql = strtoupper($spec['type']);

        if ($spec['type'] === 'enum') {
            $sql .= '(' . implode(', ', array_map(static fn ($v) => "'{$v}'", $spec['enum'])) . ')';
        } elseif ($spec['type'] === 'decimal') {
            $sql .= "({$spec['precision']},{$spec['scale']})";
        } elseif ($spec['size'] > 0 && !self::isIntegerType($spec['type'])) {
            $sql .= "({$spec['size']})";
        }

        if ($spec['unsigned']) {
            $sql .= ' UNSIGNED';
        }

        $sql .= $spec['nullable'] ? ' NULL' : ' NOT NULL';

        if ($spec['has_default']) {
            $sql .= " DEFAULT '{$spec['default']}'";
        }

        if ($spec['autoincrement']) {
            $sql .= ' AUTO_INCREMENT';
        }

        return $sql;
    }

    private function integerType(string $type): self
    {
        $this->type = $type;
        $this->size = 0;

        return $this;
    }

    private function textType(string $type): self
    {
        $this->type = $type;
        $this->size = 0;

        return $this;
    }

    private function dateType(string $type): self
    {
        $this->type = $type;
        $this->size = 0;

        return $this;
    }

    private function binaryType(string $type): self
    {
        $this->type = $type;
        $this->size = 0;

        return $this;
    }
}
