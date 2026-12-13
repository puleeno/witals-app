<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Contracts\DataStoreInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\Executors\ProcessorNodeExecutor;

final class SaveRecordingStore implements DataStoreInterface
{
    public array $saved = [];

    public function save(string $url, ?string $html, ?string $content, array $meta = []): bool
    {
        $this->saved[] = ['url' => $url, 'html' => $html, 'content' => $content, 'meta' => $meta];

        return true;
    }
}

final class ProcessorNodeExecutorTest extends TestCase
{
    public function testSavesEachExtractedDataItem(): void
    {
        $store = new SaveRecordingStore();
        $context = new ExecutionContext(FlowConfig::fromArray(['nodes' => [['id' => 'n', 'type' => 'start']], 'edges' => []]));
        $context->addExtractedData([
            'url' => 'https://a.com/1',
            'html' => '<p>hi</p>',
            'title' => 't',
        ]);

        $executor = new ProcessorNodeExecutor($store);
        $result = $executor->execute(['id' => 'p', 'type' => 'processor'], $context);

        $this->assertTrue($result->isSuccess());
        $this->assertCount(1, $result->getOutput());
        $this->assertCount(1, $store->saved);
        $this->assertSame('https://a.com/1', $store->saved[0]['url']);
        $this->assertSame('<p>hi</p>', $store->saved[0]['html']);
    }
}
