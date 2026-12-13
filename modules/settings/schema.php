<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `settings` — key/value hợp nhất (thay cho legacy `settings`,
 * `settingshow`, `static`, `static_text` và config `banner_slider`).
 *
 * Key đang dùng cho site này:
 *   site_name, site_description, …     ← legacy settings.setting_name
 *   site_options                       ← JSON legacy settingshow (hotline, company…)
 *   footer, copyright                  ← legacy static (inwhere)
 *   service_badges                     ← JSON array legacy static_text
 *   slideshow                          ← JSON config legacy banner_slider
 *   site_logo                          ← path ảnh logo (legacy logo :logosite:)
 */
return Schema::make('settings')
    ->version('1.0.0')
    ->table('settings', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->string('name', 255);                 // key (legacy setting_name)
        $t->mediumText('value');                 // legacy setting_value / JSON blob
        $t->datetime('updated_at')->nullable();

        $t->unique(['name']);
    });
