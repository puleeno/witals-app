<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\Executors\StartNodeExecutor;

final class StartNodeExecutorTest extends TestCase
{
    private function context(): ExecutionContext
    {
        $flow = FlowConfig::fromArray(['nodes' => [['id' => 'n', 'type' => 'start']], 'edges' => []]);

        return new ExecutionContext($flow);
    }

    public function testCollectsUrlsFromNodeConfig(): void
    {
        $executor = new StartNodeExecutor();
        $result = $executor->execute(
            ['id' => 's', 'type' => 'start', 'urls' => ['https://a.com/1', 'https://a.com/1']],
            $this->context()
        );

        $this->assertTrue($result->isSuccess());
        $this->assertCount(1, $result->getOutput());
        $this->assertSame('https://a.com/1', $result->getOutput()[0]['url']);
    }

    public function testSourceUrlRequiresUrl(): void
    {
        $executor = new StartNodeExecutor();
        $this->expectException(\InvalidArgumentException::class);
        $executor->execute(['id' => 's', 'type' => 'start', 'source' => 'url'], $this->context());
    }
}
