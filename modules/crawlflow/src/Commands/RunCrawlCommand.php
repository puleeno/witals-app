<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Commands;

use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\FlowExecutor;
use Modules\CrawlFlow\Flow\NodeRegistry;
use Modules\CrawlFlow\Flow\Executors\HtmlDataExtractorNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\ProcessorNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\StartNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\WorkerNodeExecutor;
use Modules\CrawlFlow\Contracts\DataStoreInterface;
use Modules\CrawlFlow\Contracts\UrlSourceInterface;
use Modules\CrawlFlow\Sources\SimpleUrlSource;
use Modules\CrawlFlow\Sources\SitemapUrlSource;
use Modules\CrawlFlow\Sources\UrlsFileUrlSource;
use Witals\Framework\Console\Command;

/**
 * `php ./witals crawlflow` — run a CrawlFlow (JSON config) or a
 * default sitemap/urls.txt flow.
 */
class RunCrawlCommand extends Command
{
    protected string $name = 'crawlflow';
    protected string $description = 'Run a CrawlFlow (JSON config) or a default sitemap/urls.txt flow';

    public function handle(array $args): int
    {
        $options = $this->parseOptions($args);

        try {
            $flow = $this->resolveFlow($options);
            $registry = $this->buildRegistry($flow);
            $executor = new FlowExecutor($registry);
            $context = $executor->execute($flow);

            $result = $context->getResult();
            $this->line(sprintf(
                'completed=%s repository=%d extracted=%d processed=%d errors=%d',
                $result['completed'] ? 'yes' : 'no',
                $result['repository_count'],
                $result['extracted_count'],
                $result['processed_count'],
                count($result['errors']),
            ));

            foreach ($result['errors'] as $error) {
                $this->line('ERROR: ' . (string) $error['message']);
            }

            return 0;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }
    }

    /**
     * @param array<string, mixed> $options
     * @return FlowConfig
     */
    private function resolveFlow(array $options): FlowConfig
    {
        if (isset($options['config']) && $options['config'] !== true) {
            $data = json_decode((string) $options['config'], true);
            if (!is_array($data)) {
                throw new \InvalidArgumentException('Invalid flow config JSON');
            }

            return FlowConfig::fromArray($data);
        }

        $nodes = [
            [
                'id' => 'start-1',
                'type' => 'start',
                'source' => (string) ($options['source'] ?? 'sitemap'),
                'base_url' => (string) ($options['base-url'] ?? 'https://xanhvina.com'),
                'sitemap_path' => '/sitemap.xml',
                'urls_file' => isset($options['urls-file']) ? (string) $options['urls-file'] : null,
            ],
            ['id' => 'repo-1', 'type' => 'repository'],
            [
                'id' => 'worker-1',
                'type' => 'worker',
                'rules' => [],
            ],
            ['id' => 'extractor-1', 'type' => 'html-data-extractor'],
            ['id' => 'processor-1', 'type' => 'processor'],
        ];

        $edges = [
            ['source' => 'start-1', 'target' => 'repo-1'],
            ['source' => 'start-1', 'target' => 'worker-1'],
            ['source' => 'worker-1', 'target' => 'extractor-1'],
            ['source' => 'extractor-1', 'target' => 'processor-1'],
        ];

        return FlowConfig::fromArray(['projectSettings' => [], 'nodes' => $nodes, 'edges' => $edges]);
    }

    /**
     * @return NodeRegistry
     */
    private function buildRegistry(FlowConfig $flow): NodeRegistry
    {
        $registry = new NodeRegistry();

        foreach ($flow->getNodes() as $node) {
            $type = (string) ($node['type'] ?? '');
            if ($type === 'start') {
                $registry->register(new StartNodeExecutor($this->sourceFor($node)));
            } elseif ($type === 'worker') {
                $registry->register(new WorkerNodeExecutor($node['rules'] ?? []));
            } elseif ($type === 'html-data-extractor') {
                $registry->register(new HtmlDataExtractorNodeExecutor());
            } elseif ($type === 'processor') {
                $store = $this->cycleStore();
                $registry->register(new ProcessorNodeExecutor($store));
            }
        }

        return $registry;
    }

    /**
     * @param array<string, mixed> $node
     * @return UrlSourceInterface
     */
    private function sourceFor(array $node): UrlSourceInterface
    {
        $source = $node['source'] ?? 'url';
        if ($source === 'url') {
            return new SimpleUrlSource(is_array($node['urls'] ?? null) ? $node['urls'] : []);
        }

        if ($source === 'sitemap') {
            return new SitemapUrlSource([
                'base_url' => (string) ($node['base_url'] ?? 'https://xanhvina.com'),
                'sitemap_path' => (string) ($node['sitemap_path'] ?? '/sitemap.xml'),
                'timeout' => 30,
            ]);
        }

        if ($source === 'urls-file') {
            return new UrlsFileUrlSource((string) ($node['file'] ?? ''));
        }

        throw new \InvalidArgumentException("Unknown source: {$source}");
    }

    private function cycleStore(): ?DataStoreInterface
    {
        if (!$this->app->has(\Cycle\Database\DatabaseInterface::class)) {
            return null;
        }

        return new \Modules\DataMigrate\Stores\CycleDatabaseStore(
            $this->app->make(\Cycle\Database\DatabaseInterface::class),
            'data_migrate',
        );
    }
}
