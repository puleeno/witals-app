<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `news` — khai báo đầy đủ theo cấu trúc thật trong DB (parity với
 * legacy). Diff phải báo "up to date"; cột nào thêm sau này khai báo ở đây
 * rồi chạy `php witals schema:apply` (hoặc tạo migration bằng schema:make).
 */
return Schema::make('news')
    ->version('1.1.0')
    ->table('news', function (TableDefinition $t): void {
        $t->id('id_news')->unsigned();

        $t->int('id_category')->nullable()->default(0);
        $t->string('name')->nullable();
        $t->string('title')->nullable();
        $t->text('description')->nullable();
        $t->string('keywords')->nullable();
        $t->string('image')->nullable();
        $t->text('intro')->nullable();
        $t->text('content')->nullable();
        $t->int('ngay_dang')->nullable()->default(0);
        $t->int('showdate')->nullable()->default(0);
        $t->int('thu_tu')->nullable()->default(0);
        $t->int('active')->nullable()->default(1);
        $t->bigInt('id_user')->nullable()->default(0);
        $t->text('file')->nullable();
        $t->int('tieubieu')->nullable()->default(0);
        $t->int('hit')->nullable()->default(0);
        $t->tinyInt('hot')->nullable()->default(0);
        $t->tinyInt('inhome')->nullable()->default(0);
        $t->string('groupcat', 50)->nullable()->default(0);
        $t->string('tags', 1000)->nullable();
        $t->text('header_tag')->nullable();
        $t->string('url')->nullable();
        $t->string('form_name', 32)->nullable();
        $t->string('lang', 20)->nullable();
    });
