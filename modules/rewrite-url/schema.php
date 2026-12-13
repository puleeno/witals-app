<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `url_rewrites` — alias/redirect URL (hợp nhất legacy `url` + `direct`).
 *
 * `kind`: alias  = request_path phục vụ nội dung tại target_path
 *         redirect = 301 từ request_path → target_path
 *
 * Là chỗ lưu URL legacy khi rebuild site khác — giữ nguyên cấu trúc URL cũ.
 */
return Schema::make('rewrite-url')
    ->version('1.0.0')
    ->table('url_rewrites', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('request_path', 600)->nullable();  // legacy `url` / `url_old`
        $t->string('target_path', 1000)->nullable();  // legacy `real_url` / `url_new`
        $t->string('entity_type', 255)->nullable();   // legacy `data_type` / `dt_table`
        $t->bigInt('entity_id')->default(0);          // legacy `id_item`
        $t->bigInt('category_id')->default(0);
        $t->string('lang', 255)->nullable();
        $t->string('page', 255)->nullable();
        $t->string('kind', 20)->default('alias');     // alias|redirect
        $t->bigInt('created_by')->nullable();         // legacy `id_user`
        $t->datetime('created_at')->nullable();

        $t->index(['request_path']);
        $t->index(['entity_type', 'entity_id']);
    });
