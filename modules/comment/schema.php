<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `comments` — bình luận/rating đa hình (thay cho legacy `comments`).
 *
 * entity_type/entity_id = legacy `table_name` + `id_value`
 * (cột `id_item` legacy chỉ chứa tên cột 'id_product').
 */
return Schema::make('comment')
    ->version('1.0.0')
    ->table('comments', function (TableDefinition $t): void {
        $t->id('id');

        $t->string('entity_type', 50)->nullable();  // legacy `table_name`
        $t->string('entity_id', 50)->nullable();    // legacy `id_item`
        $t->int('parent_id')->nullable();           // legacy `parentid`
        $t->string('author_name', 255)->nullable(); // legacy `name`
        $t->string('email', 255)->nullable();
        $t->string('phone', 50)->nullable();
        $t->text('body')->nullable();               // legacy `comment`
        $t->int('rating')->default(3);              // legacy `star_rate`
        $t->int('like_count')->default(0);          // legacy `user_like`
        $t->int('is_active')->default(0);
        $t->int('sort_order')->default(0);
        $t->int('moderated_by')->nullable();        // legacy `id_admin`
        $t->datetime('created_at')->nullable();     // legacy `createdate`

        $t->index(['entity_type', 'entity_id']);
    });
