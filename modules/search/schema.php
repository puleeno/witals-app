<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `search_index` — index tìm kiếm denormalised
 * (thay cho legacy `search_content`, giữ cột *_unsign cho LIKE không dấu).
 */
return Schema::make('search')
    ->version('1.0.0')
    ->table('search_index', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('entity_type', 255)->nullable(); // legacy `table_name`
        $t->bigInt('entity_id')->nullable();         // legacy `id_item_value`
        $t->int('category_id')->default(0);
        $t->text('title')->nullable();               // legacy `name`
        $t->text('title_unsign')->nullable();
        $t->longText('excerpt')->nullable();         // legacy `intro`
        $t->longText('excerpt_unsign')->nullable();
        $t->longText('body')->nullable();            // legacy `content`
        $t->longText('body_unsign')->nullable();
        $t->text('keywords')->nullable();
        $t->string('tags', 1000)->nullable();
        $t->string('url', 1024)->nullable();
        $t->string('image', 255)->nullable();
        $t->string('lang', 20)->nullable();
        $t->tinyInt('is_active')->default(1);
        $t->datetime('published_at')->nullable();

        $t->index(['entity_type', 'entity_id']);
    });
