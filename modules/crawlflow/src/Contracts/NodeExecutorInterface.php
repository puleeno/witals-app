<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Contracts;

use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\NodeResult;

interface NodeExecutorInterface
{
    /**
     * Execute the node.
     *
     * @param array<string, mixed> $node Node configuration
     */
    public function execute(array $node, ExecutionContext $context): NodeResult;

    /**
     * Check if this executor supports the given node type.
     */
    public function supports(string $nodeType): bool;
}
