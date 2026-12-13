<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `seo_meta` — SEO meta theo URL/entity (giữ nguyên structure legacy
 * `seo_meta` vì đã chuẩn hoá sẵn; chỉ khai báo bằng PHP DSL).
 */
return Schema::make('seo')
    ->version('1.0.0')
    ->table('seo_meta', function (TableDefinition $t): void {
        $t->id('id');

        $t->string('entity_type', 50)->nullable();
        $t->int('entity_id')->nullable();
        $t->string('url', 255)->nullable();
        $t->string('title', 255)->nullable();
        $t->text('description')->nullable();
        $t->string('keywords', 255)->nullable();
        $t->string('canonical', 255)->nullable();
        $t->string('og_image', 255)->nullable();
        $t->string('robots', 50)->nullable();
        $t->datetime('updated_at')->nullable();

        $t->unique(['url']);
        $t->index(['entity_type', 'entity_id']);
    });
