<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Commands;

use Modules\DataMigrate\Config\MigrationConfig;
use Modules\DataMigrate\Extraction\LinkExtractor;
use Modules\DataMigrate\Factory\MigrationFactory;
use Modules\DataMigrate\Migration\MigrationRunner;
use Witals\Framework\Console\Command;

/**
 * `php witals data-migrate` — crawl the old web (sitemap or urls.txt),
 * keep URL / HTML / content, and upsert into the new architecture DB.
 */
class DataMigrateCommand extends Command
{
    protected string $name = 'data-migrate';
    protected string $description = 'Migrate data from the old web (sitemap / urls.txt) into the new architecture, preserving URL, HTML, content';

    public function handle(array $args): int
    {
        $options = $this->parseOptions($args);

        $configOptions = [];
        foreach (['baseUrl' => 'base-url', 'source' => 'source', 'urlsFile' => 'urls-file', 'store' => 'store'] as $key => $opt) {
            if (isset($options[$opt]) && $options[$opt] !== true) {
                $configOptions[$key] = $options[$opt];
            }
        }

        $maxPages = null;
        if (isset($options['max-pages']) && $options['max-pages'] !== true) {
            $maxPages = (int) $options['max-pages'];
        }

        try {
            $config = MigrationConfig::fromEnv($configOptions);
            if ($maxPages !== null) {
                $config = new \Modules\DataMigrate\Config\MigrationConfig(
                    $config->baseUrl,
                    $config->source,
                    $config->urlsFile,
                    $config->store,
                    $maxPages,
                );
            }
            $config->validate();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }

        try {
            $factory = new MigrationFactory();

            $sourceConfig = $config->source === 'urls-file'
                ? ['urls_file' => (string) $config->urlsFile]
                : ['base_url' => $config->baseUrl, 'sitemap_path' => '/sitemap.xml'];

            $urlSource = $factory->createUrlSource($config->source, $sourceConfig);
            $fetcher = $factory->createPageFetcher(['timeout' => 30]);
            $store = $factory->createDataStore($config->store, $this->storeConfig($config));

            $maxPagesValue = $maxPages ?? 500;
            $runner = new MigrationRunner(
                $urlSource,
                $fetcher,
                $store,
                new LinkExtractor(),
                $config->baseUrl,
                $maxPagesValue,
            );

            $summary = $runner->run();

            $this->line(sprintf(
                'Processed: %d, fetched: %d, failed: %d, queued: %d',
                $summary['processed'],
                $summary['fetched'],
                $summary['failed'],
                $summary['queued'],
            ));

            return 0;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function storeConfig(MigrationConfig $config): array
    {
        if ($config->store === 'cycle') {
            return [
                'db' => $this->app->make(\Cycle\Database\DatabaseInterface::class),
                'table' => 'data_migrate',
            ];
        }

        return [
            'driver' => (string) (env('DB_CONNECTION', 'mysql')),
            'host' => (string) (env('DB_HOST', '127.0.0.1')),
            'port' => (int) (env('DB_PORT', 3306)),
            'dbname' => (string) (env('DB_DATABASE', 'xanhvina')),
            'user' => (string) (env('DB_USERNAME', 'root')),
            'password' => (string) (env('DB_PASSWORD', '')),
        ];
    }
}
