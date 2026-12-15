<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * `products` + `orders` — dữ liệu commerce (thay cho legacy `product`, `orders`).
 *
 * products: giá lưu NUMBER (legacy `price` là varchar lẫn "Liên hệ báo giá"
 * → giá trị text chuyển sang `price_label`, số parse sang DECIMAL).
 * orders:   giữ nguyên id legacy; gateway fields (transStatus, BankCode…)
 *           chuẩn hoá snake_case ngay trên orders (payment legacy rỗng).
 */
return Schema::make('ecommerce')
    ->version('1.0.0')
    ->table('products', function (TableDefinition $t): void {
        $t->id('id');

        $t->int('category_id')->default(0);
        $t->string('title', 255);                    // legacy `name`
        $t->string('url', 255)->nullable();
        $t->string('sku', 50)->nullable();           // legacy `ma`
        $t->decimal('price', 15, 2)->nullable();     // legacy `price` (số)
        $t->string('price_label', 100)->nullable();  // "Liên hệ báo giá"…
        $t->tinyInt('discount_percent')->default(0); // legacy `km` (%)
        $t->decimal('discount_price', 15, 2)->nullable(); // legacy `pricekm`
        $t->string('unit', 255)->nullable();         // legacy `don_vi`
        $t->text('summary')->nullable();             // legacy `intro`
        $t->text('summary_html')->nullable();        // legacy `intro_html`
        $t->mediumText('body')->nullable();          // legacy `content`
        $t->text('accessories')->nullable();
        $t->string('versions', 512)->nullable();     // legacy `product_ver`
        $t->string('dimensions', 600)->nullable();   // legacy `kichthuoc`
        $t->string('image', 255)->nullable();
        $t->tinyInt('is_active')->default(1);
        $t->tinyInt('is_new')->default(0);           // legacy `moi`
        $t->int('sort_order')->default(0);
        $t->int('view_count')->default(0);           // legacy `hit`
        $t->datetime('published_at')->nullable();    // legacy `ngay_dang`
        $t->string('seo_title', 600)->nullable();    // legacy `title`
        $t->text('seo_description')->nullable();
        $t->text('seo_keywords')->nullable();
        $t->string('canonical', 512)->nullable();
        $t->text('header_html')->nullable();         // legacy `header_tag`
        $t->string('tags', 1000)->nullable();
        $t->string('group_category_ids', 1000)->nullable(); // legacy `groupcat`
        $t->bigInt('created_by')->default(0);        // legacy `id_user`
        $t->json('extra')->nullable();               // field dài hơi (size/color/tabs…)
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['category_id']);
        $t->index(['url']);
    })
    ->table('orders', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->bigInt('code')->default(0);
        $t->tinyText('session_key')->nullable();     // legacy `session`
        $t->string('username', 255)->nullable();
        $t->string('customer_name', 100)->nullable();// legacy `name`
        $t->string('customer_email', 50)->nullable();
        $t->string('customer_phone', 255)->nullable();
        $t->string('customer_address', 512)->nullable();
        $t->text('note')->nullable();                // legacy `content`
        $t->decimal('total', 15, 0)->default(0);
        $t->tinyInt('status')->default(0);
        $t->tinyInt('is_read')->default(0);          // legacy `xem`
        $t->int('pay_status')->default(0);
        $t->string('payment_type', 256)->nullable();
        $t->string('trans_status', 256)->nullable();     // legacy `transStatus`
        $t->string('transaction_no', 256)->nullable();   // legacy `TransactionNo`
        $t->string('response_code', 16)->nullable();     // legacy `ResponseCode`
        $t->string('bank_code', 128)->nullable();        // legacy `BankCode`
        $t->string('paid_at', 64)->nullable();           // legacy `PayDate`
        $t->string('order_info', 512)->nullable();       // legacy `OrderInfo`
        $t->string('customer_ip', 50)->nullable();
        $t->string('customer_location', 128)->nullable(); // legacy `customer_loc`
        $t->datetime('created_at')->nullable();           // legacy `createdate`
        $t->datetime('updated_at')->nullable();           // legacy `last_update`

        $t->index(['status']);
    });
