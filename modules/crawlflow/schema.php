<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

/**
 * Bảng crawlflow_projects / crawlflow_configs / crawlflow_executions
 * — trạng thái của các flow crawl được định nghĩa trong CrawlFlow.
 */
return Schema::make('crawlflow')
    ->version('1.0.0')
    ->table('crawlflow_projects', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->string('name', 255);
        $t->tinyInt('is_active')->default(1);
        $t->datetime('created_at')->nullable();
        $t->datetime('updated_at')->nullable();
    })
    ->table('crawlflow_configs', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->int('project_id')->nullable();
        $t->json('config')->nullable();
        $t->datetime('updated_at')->nullable();
    })
    ->table('crawlflow_executions', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->int('config_id')->nullable();
        $t->string('status', 32);
        $t->datetime('started_at')->nullable();
        $t->datetime('finished_at')->nullable();
    });
