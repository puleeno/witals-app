<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\Executors\WorkerNodeExecutor;

final class WorkerNodeExecutorTest extends TestCase
{
    public function testFiltersResourcesByRules(): void
    {
        $context = new ExecutionContext(FlowConfig::fromArray([
            'nodes' => [['id' => 'n', 'type' => 'start']],
            'edges' => [],
        ]));

        $context->addResource(['url' => 'https://a.com/1', 'title' => 'Hello Post']);
        $context->addResource(['url' => 'https://a.com/2', 'title' => 'Hello World']);

        $executor = new WorkerNodeExecutor([['field' => 'title', 'operator' => 'contains', 'value' => 'Hello Post']]);
        $result = $executor->execute(['id' => 'w', 'type' => 'worker'], $context);

        $this->assertTrue($result->isSuccess());
        $this->assertCount(1, $result->getOutput());
        $this->assertSame('https://a.com/1', $result->getOutput()[0]['url']);
    }
}
