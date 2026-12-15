<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `newsletter_subscribers` — hợp nhất legacy `newsletter` + `newsletter_subscribers`.
 */
return Schema::make('newsletter')
    ->version('1.0.0')
    ->table('newsletter_subscribers', function (TableDefinition $t): void {
        $t->id('id');

        $t->string('email', 255);
        $t->string('name', 255)->nullable();
        $t->string('phone', 50)->nullable();
        $t->string('address', 255)->nullable();
        $t->text('message')->nullable();
        $t->datetime('created_at')->nullable();

        $t->unique(['email']);
    });
