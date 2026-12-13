<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Factory;

use Cycle\Database\DatabaseInterface;
use Modules\DataMigrate\Contracts\DataStoreInterface;
use Modules\DataMigrate\Contracts\PageFetcherInterface;
use Modules\DataMigrate\Contracts\UrlSourceInterface;
use Modules\DataMigrate\Fetchers\HttpPageFetcher;
use Modules\DataMigrate\Sources\SitemapUrlSource;
use Modules\DataMigrate\Sources\UrlsFileUrlSource;
use Modules\DataMigrate\Stores\CycleDatabaseStore;
use Modules\DataMigrate\Stores\PdoDataStore;

/**
 * Factory: create the collaborators (URL source, page fetcher, data store)
 * from the migration configuration.
 */
final class MigrationFactory
{
    /**
     * @param array<string, mixed> $config
     * @return UrlSourceInterface
     */
    public function createUrlSource(string $source, array $config): UrlSourceInterface
    {
        return match ($source) {
            'sitemap' => new SitemapUrlSource($this->sitemapConfig($config)),
            'urls-file' => new UrlsFileUrlSource((string) ($config['urls_file'] ?? '')),
            default => throw new \InvalidArgumentException("Unknown source: {$source}"),
        };
    }

    /**
     * @param array<string, mixed> $config
     * @return PageFetcherInterface
     */
    public function createPageFetcher(array $config): PageFetcherInterface
    {
        return new HttpPageFetcher($config);
    }

    /**
     * @param array<string, mixed> $config
     * @return DataStoreInterface
     */
    public function createDataStore(string $store, array $config): DataStoreInterface
    {
        if ($store === 'cycle') {
            if (!isset($config['db']) || !$config['db'] instanceof DatabaseInterface) {
                throw new \RuntimeException('cycle store requires a Cycle DatabaseInterface instance in config["db"]');
            }

            $table = (string) ($config['table'] ?? 'data_migrate');

            return new CycleDatabaseStore($config['db'], $table);
        }

        if ($store === 'pdo') {
            return new PdoDataStore($config);
        }

        throw new \InvalidArgumentException("Unknown store: {$store}");
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function sitemapConfig(array $config): array
    {
        return array_merge([
            'base_url' => (string) ($config['base_url'] ?? 'https://xanhvina.com'),
            'sitemap_path' => (string) ($config['sitemap_path'] ?? '/sitemap.xml'),
            'timeout' => 30,
        ], $config);
    }
}
