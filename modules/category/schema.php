<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `categories` — taxonomy + nav tree (thay cho legacy `category`).
 *
 * `position` = legacy `vitri` (marker `:menubar:`, `:slideshow:`, `:logosite:`,
 * `:cathome:`, `:menutop:`, `:boxmenufooter:`) — SiteContext và các section
 * trang chủ query `position LIKE '%:…:%'`.
 */
return Schema::make('category')
    ->version('1.0.0')
    ->table('categories', function (TableDefinition $t): void {
        $t->id('id');

        $t->int('parent_id')->default(0);          // legacy `parentid`
        $t->string('name', 255);
        $t->string('url', 255)->nullable();        // full path (rewrite KIND_PATH)
        $t->string('data_type', 50)->nullable();   // product|news|info|service|contact|home
        $t->string('position', 600)->nullable();   // legacy `vitri`
        $t->int('sort_order')->default(0);         // legacy `thu_tu`
        $t->int('is_active')->default(1);          // legacy `active`
        $t->string('image', 255)->nullable();
        $t->text('body')->nullable();              // legacy `content`
        $t->text('intro')->nullable();
        $t->string('seo_title', 255)->nullable();  // legacy `title`
        $t->text('seo_description')->nullable();   // legacy `description`
        $t->string('seo_keywords', 255)->nullable();
        $t->string('canonical', 512)->nullable();
        $t->string('target', 256)->nullable();
        $t->string('image_adv', 600)->nullable();  // legacy `imageadv`
        $t->string('lang', 20)->nullable();
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();    // legacy `last_modify`

        $t->index(['parent_id']);
        $t->index(['data_type']);
    });
