<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `users` — admin accounts (thay cho legacy `users`).
 *
 * Cột junk (`yahoo`, `showed`) bỏ; `lastvisit` unix → `last_login_at` DATETIME.
 */
return Schema::make('dashboard')
    ->version('1.0.0')
    ->table('users', function (TableDefinition $t): void {
        $t->bigId('id');

        $t->string('username', 255);
        $t->string('name', 255)->nullable();
        $t->string('email', 255)->nullable();
        $t->string('password', 255);
        $t->string('phone', 255)->nullable();       // legacy `telephone`
        $t->string('address', 300)->nullable();
        $t->string('avatar', 1000)->nullable();     // legacy `image`
        $t->tinyInt('is_active')->default(0);       // legacy `active`
        $t->tinyInt('is_super')->default(0);        // legacy `super`
        $t->datetime('last_login_at')->nullable();  // legacy `lastvisit` (unix)
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();

        $t->unique(['username']);
    });
