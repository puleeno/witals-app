<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Contracts\NodeExecutorInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\NodeRegistry;
use Modules\CrawlFlow\Flow\NodeResult;

final class NodeRegistryTest extends TestCase
{
    public function testRegistersExecutorBySupportedType(): void
    {
        $registry = new NodeRegistry();
        $executor = new StartLikeExecutor();

        $registry->register($executor);

        $this->assertTrue($registry->hasExecutor('start'));
        $this->assertSame($executor, $registry->getExecutor('start'));
        $this->assertNull($registry->getExecutor('worker'));
    }
}

final class StartLikeExecutor implements NodeExecutorInterface
{
    public function execute(array $node, ExecutionContext $context): NodeResult
    {
        return NodeResult::success([]);
    }

    public function supports(string $nodeType): bool
    {
        return $nodeType === 'start';
    }
}
