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
 *
 * Slider builder (nhiều slider):
 * - `sliders`        — 1 dòng = 1 slider (name, slug, config JSON SliderConfig).
 * - `slider_slides`  — slide của slider, `config` = JSON SlideItem.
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
    })
    ->table('sliders', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('name', 255);
        $t->string('slug', 191);
        $t->json('config')->nullable();         // SliderConfig (không có slides)
        $t->tinyInt('is_active')->default(1);
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->unique(['slug']);
    })
    ->table('slider_slides', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->bigInt('slider_id')->default(0);
        $t->json('config')->nullable();         // SlideItem (kind, imageUrl, kicker…)
        $t->bigInt('sort_order')->default(0);
        $t->tinyInt('is_active')->default(1);
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->index(['slider_id']);
    });
