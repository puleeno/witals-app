<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `banners` — slide banner/slideshow (thay cho các slide trong legacy
 * `logo` có category `position LIKE '%:slideshow:%'`).
 *
 * Config cấp slider (layout, transition, autoplay) chuyển sang `settings`
 * key `slideshow` (JSON) — không còn bảng `banner_slider`.
 *
 * `meta` = JSON trong legacy `logo.comment` (kicker, description, kind, align…).
 */
return Schema::make('banner-slider')
    ->version('1.0.0')
    ->table('banners', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->bigInt('category_id')->default(0);
        $t->string('title', 255)->nullable();   // legacy `name` (headline)
        $t->string('image', 255)->nullable();
        $t->string('link', 255)->nullable();    // legacy `link` (ctaHref)
        $t->string('target', 255)->nullable();
        $t->bigInt('sort_order')->default(0);   // legacy `thu_tu` (10, 20, 30…)
        $t->tinyInt('is_active')->default(1);
        $t->json('meta')->nullable();           // legacy `logo.comment`
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['category_id']);
    });
