<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Providers;

use Witals\Framework\Support\ServiceProvider;
use Rake\Manager\DataSourceManager;
use Rake\Manager\HttpClientManager;
use Rake\Http\SymfonyHttpClientAdapter;

/**
 * Wires the rake-php core (data sources + HTTP client) and registers the
 * `data-migrate` CLI command.
 */
class DataMigrateServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        DataSourceManager::registerType('sitemap', \Rake\DataSource\SitemapDataSource::class);
        DataSourceManager::registerType('url-list', \Rake\DataSource\UrlListDataSource::class);

        HttpClientManager::register('symfony', new SymfonyHttpClientAdapter([]));
        HttpClientManager::setDefaultClientName('symfony');

        if (in_array(PHP_SAPI, ['cli', 'phpdbg'], true) && $this->app->has(\Witals\Framework\Console\Kernel::class)) {
            $kernel = $this->app->make(\Witals\Framework\Console\Kernel::class);
            $kernel->register(\Modules\DataMigrate\Commands\DataMigrateCommand::class);
        }
    }
}
