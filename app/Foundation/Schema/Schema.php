<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Entry point of the module schema DSL.
 *
 *     use App\Foundation\Schema\Schema;
 *     use App\Foundation\Schema\TableDefinition;
 *
 *     return Schema::make('banner-slider')
 *         ->version('1.0.0')
 *         ->table('banner_slider', function (TableDefinition $t): void {
 *             $t->id();
 *             $t->string('name', 191)->nullable();
 *             $t->index(['name']);
 *         });
 */
final class Schema
{
    public static function make(string $module): SchemaDefinition
    {
        return new SchemaDefinition($module);
    }
}
