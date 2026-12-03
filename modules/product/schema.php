<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `product` — khai báo bằng PHP DSL (thay cho schema.json cũ).
 * Tương đương 100% với schema.json trước đó (cùng cột, cùng default).
 */
return Schema::make('product')
    ->version('1.0.0')
    ->table('product', function (TableDefinition $t): void {
        $t->id('id_product');

        $t->int('id_category')->nullable()->default(0);
        $t->string('name', 255);
        $t->string('image', 255)->nullable();
        $t->string('price', 50)->nullable();
        $t->string('km', 50)->nullable();
        $t->string('pricekm', 50)->nullable();
        $t->text('intro')->nullable();
        $t->text('content')->nullable();
        $t->int('active')->default(1);
        $t->string('url', 255)->nullable();
        $t->string('ma', 50)->nullable();
        $t->int('ngay_dang')->nullable()->default(0);
        $t->int('thu_tu')->nullable()->default(0);
        $t->int('hit')->nullable()->default(0);
    });
