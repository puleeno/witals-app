<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `content` — nội dung generic cho MỌI type editorial
 * (news / page / service / video / job / project / …).
 *
 * Thay cho các bảng legacy: news, info, service, video, tuyendung,
 * du_an, article, album, download… — một dòng = một mục, `type` phân loại.
 * Field riêng theo type bỏ vào cột JSON `extra`.
 */
return Schema::make('content')
    ->version('1.0.0')
    ->table('content', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('type', 32)->default('news');          // news|page|service|video|job|…
        $t->int('category_id')->default(0);
        $t->string('title', 255);                         // legacy `name`
        $t->string('url', 1000)->nullable();              // slug (rewrite KIND_CATEGORIZED)
        $t->text('excerpt')->nullable();                  // legacy `intro`
        $t->text('excerpt_list')->nullable();             // legacy `intro_list`
        $t->mediumText('body')->nullable();               // legacy `content`
        $t->string('image', 255)->nullable();
        $t->string('seo_title', 255)->nullable();         // legacy `title`
        $t->text('seo_description')->nullable();          // legacy `description`
        $t->string('seo_keywords', 255)->nullable();
        $t->text('header_html')->nullable();              // legacy `header_tag`
        $t->string('canonical', 512)->nullable();
        $t->string('tags', 1000)->nullable();
        $t->string('group_category_ids', 1000)->nullable(); // legacy `groupcat` `:7::8:`
        $t->tinyInt('is_active')->default(1);
        $t->tinyInt('is_featured')->default(0);           // legacy `tieubieu`
        $t->tinyInt('on_home')->default(0);               // legacy `inhome`
        $t->int('sort_order')->default(0);                // legacy `thu_tu`
        $t->int('view_count')->default(0);                // legacy `hit`
        $t->datetime('published_at')->nullable();         // legacy `ngay_dang` (unix)
        $t->string('lang', 20)->nullable();
        $t->bigInt('created_by')->default(0);             // legacy `id_user`
        $t->json('extra')->nullable();                    // field riêng theo type
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['category_id']);
        $t->index(['type']);
        $t->index(['published_at']);
    });
