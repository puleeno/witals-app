<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `data_migrate` — kết quả migrate từ web cũ.
 * Mỗi dòng = 1 URL, giữ nguyên URL, HTML (html) và Content (content).
 */
return Schema::make('data-migrate')
    ->version('1.0.0')
    ->table('data_migrate', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('url', 512);
        $t->longText('html')->nullable();
        $t->longText('content')->nullable();
        $t->string('status', 32)->default('ok');
        $t->int('http_status')->nullable();
        $t->string('source', 32)->nullable();
        $t->datetime('fetched_at')->nullable();
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->unique(['url']);
    });
