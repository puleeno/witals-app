<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `media` — thư viện ảnh đa hình (thay cho legacy `sys_image`).
 *
 * Một ảnh gắn vào bất kỳ entity nào qua (entity_type, entity_id):
 * entity_type = tên bảng gốc ('product', 'news', …), entity_id = id thật
 * (legacy `id_value`; cột `id_item` chỉ chứa tên cột kiểu 'id_product').
 */
return Schema::make('media')
    ->version('1.0.0')
    ->table('media', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('entity_type', 128)->nullable();   // legacy `table_name`
        $t->bigInt('entity_id')->nullable();          // legacy `id_value`
        $t->bigInt('category_id')->nullable();
        $t->string('title', 500)->nullable();         // legacy `name`
        $t->text('caption')->nullable();              // legacy `image_desc`
        $t->string('path', 600)->nullable();          // legacy `image`
        $t->string('type_code', 128)->nullable();     // nhóm ảnh (gallery, banner…)
        $t->bigInt('sort_order')->default(0);         // legacy `thu_tu`
        $t->int('is_active')->default(1);
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['entity_type', 'entity_id']);
        $t->index(['category_id']);
    });
