<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng `index_requests` — hàng đợi submit Google Index API
 * (thay cho legacy `auto_index`, đổi tên cho rõ nghĩa).
 */
return Schema::make('auto-index')
    ->version('1.0.0')
    ->table('index_requests', function (TableDefinition $t): void {
        $t->id('id');

        $t->string('url', 255);
        $t->string('entity_type', 50)->nullable();
        $t->int('entity_id')->nullable();
        $t->string('status', 20)->default('pending'); // pending|ok|error|skipped
        $t->text('response')->nullable();
        $t->datetime('submitted_at')->nullable();

        $t->unique(['url']);
        $t->index(['status']);
    });
