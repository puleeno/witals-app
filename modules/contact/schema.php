<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `form_submissions` — inbox hợp nhất mọi form gửi từ trang public
 * (thay cho legacy `contact`, `faq`/sendquestion, `tuyendung_request`).
 *
 * `form` phân loại nguồn: contact | faq | job | callback…
 */
return Schema::make('contact')
    ->version('1.0.0')
    ->table('form_submissions', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('form', 32)->default('contact');
        $t->string('name', 255)->nullable();
        $t->string('email', 255)->nullable();
        $t->string('phone', 255)->nullable();
        $t->string('address', 255)->nullable();
        $t->string('subject', 1024)->nullable();
        $t->text('body')->nullable();        // legacy `content` / `message`
        $t->string('url', 512)->nullable();  // trang gửi
        $t->string('file', 512)->nullable(); // đính kèm (job CV)
        $t->int('is_read')->default(0);      // legacy `xem`
        $t->tinyInt('status')->default(1);
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['form']);
        $t->index(['created_at']);
    });
