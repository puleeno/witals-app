<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\FlowExecutor;
use Modules\CrawlFlow\Flow\NodeRegistry;
use Modules\CrawlFlow\Flow\Executors\HtmlDataExtractorNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\ProcessorNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\StartNodeExecutor;
use Modules\CrawlFlow\Flow\Executors\WorkerNodeExecutor;
use Modules\CrawlFlow\Contracts\DataStoreInterface;

final class FakeStore implements DataStoreInterface
{
    public array $saved = [];

    public function save(string $url, ?string $html, ?string $content, array $meta = []): bool
    {
        $this->saved[] = $url;

        return true;
    }
}

final class FlowExecutorTest extends TestCase
{
    public function testRunsFullSimpleFlow(): void
    {
        $flow = FlowConfig::fromArray([
            'projectSettings' => [],
            'nodes' => [
                ['id' => 'start-1', 'type' => 'start', 'urls' => ['https://a.com/1']],
                ['id' => 'repo-1', 'type' => 'repository'],
                ['id' => 'worker-1', 'type' => 'worker', 'rules' => []],
                ['id' => 'extractor-1', 'type' => 'html-data-extractor'],
                ['id' => 'processor-1', 'type' => 'processor'],
            ],
            'edges' => [
                ['source' => 'start-1', 'target' => 'repo-1'],
                ['source' => 'start-1', 'target' => 'worker-1'],
                ['source' => 'worker-1', 'target' => 'extractor-1'],
                ['source' => 'extractor-1', 'target' => 'processor-1'],
            ],
        ]);

        $store = new FakeStore();
        $registry = new NodeRegistry();
        $registry->register(new StartNodeExecutor());
        $registry->register(new WorkerNodeExecutor([]));
        $registry->register(new HtmlDataExtractorNodeExecutor());
        $registry->register(new ProcessorNodeExecutor($store));

        $executor = new FlowExecutor($registry);
        $context = $executor->execute($flow);

        $result = $context->getResult();
        $this->assertTrue($result['completed']);
        $this->assertSame(1, $result['repository_count']);
        $this->assertSame(0, $result['extracted_count']);
        $this->assertSame(0, $result['processed_count']);
    }
}
