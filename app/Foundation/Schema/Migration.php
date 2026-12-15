<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

use Cycle\Database\DatabaseInterface;

/**
 * One versioned migration file.
 *
 * modules/banner-slider/migrations/0001_add_thumb_to_logo.php:
 *
 *     return Migration::make('Thêm cột thumb vào bảng logo')
 *         ->up(function (SchemaMigrator $m): void {
 *             $m->table('logo')->addColumn('thumb')->string(191)->nullable();
 *         })
 *         ->down(function (SchemaMigrator $m): void {
 *             $m->table('logo')->dropColumn('thumb');
 *         });
 *
 * Callbacks receive `(SchemaMigrator $m, DatabaseInterface $db)` — the second
 * argument is there for data migrations and may be omitted.
 */
final class Migration
{
    private ?\Closure $up = null;
    private ?\Closure $down = null;

    private function __construct(public readonly string $description)
    {
    }

    public static function make(string $description): self
    {
        return new self($description);
    }

    public function up(callable $callback): self
    {
        $this->up = $callback(...);

        return $this;
    }

    public function down(callable $callback): self
    {
        $this->down = $callback(...);

        return $this;
    }

    public function hasUp(): bool
    {
        return $this->up !== null;
    }

    public function hasDown(): bool
    {
        return $this->down !== null;
    }

    public function runUp(SchemaMigrator $migrator, DatabaseInterface $db): void
    {
        if ($this->up === null) {
            throw new \RuntimeException("Migration '{$this->description}' has no up() callback.");
        }

        ($this->up)($migrator, $db);
    }

    public function runDown(SchemaMigrator $migrator, DatabaseInterface $db): void
    {
        if ($this->down === null) {
            throw new \RuntimeException("Migration '{$this->description}' has no down() callback.");
        }

        ($this->down)($migrator, $db);
    }
}
