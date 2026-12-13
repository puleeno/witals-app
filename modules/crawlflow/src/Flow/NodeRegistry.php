<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow;

use Modules\CrawlFlow\Contracts\NodeExecutorInterface;

/**
 * Registry of node executors keyed by supported node types.
 */
final class NodeRegistry
{
    /** @var array<string, NodeExecutorInterface> */
    private array $executors = [];

    public function register(NodeExecutorInterface $executor): void
    {
        foreach ($this->supportedTypes($executor) as $type) {
            $this->executors[$type] = $executor;
        }
    }

    public function getExecutor(string $nodeType): ?NodeExecutorInterface
    {
        if (isset($this->executors[$nodeType])) {
            return $this->executors[$nodeType];
        }

        foreach ($this->executors as $executor) {
            if ($executor->supports($nodeType)) {
                $this->executors[$nodeType] = $executor;

                return $executor;
            }
        }

        return null;
    }

    public function hasExecutor(string $nodeType): bool
    {
        return isset($this->executors[$nodeType]) || $this->getExecutor($nodeType) !== null;
    }

    /**
     * @return list<NodeExecutorInterface>
     */
    public function getAllExecutors(): array
    {
        $unique = [];
        $seen = [];

        foreach ($this->executors as $executor) {
            $hash = spl_object_hash($executor);
            if (!isset($seen[$hash])) {
                $unique[] = $executor;
                $seen[$hash] = true;
            }
        }

        return $unique;
    }

    /**
     * @return list<string>
     */
    private function supportedTypes(NodeExecutorInterface $executor): array
    {
        $commonTypes = ['start', 'click', 'loop', 'repository', 'reception', 'worker', 'html-data-extractor', 'csv-extractor', 'json-extractor', 'xml-extractor', 'mysql-extractor', 'processor', 'completion'];

        $types = [];
        foreach ($commonTypes as $type) {
            if ($executor->supports($type)) {
                $types[] = $type;
            }
        }

        return $types;
    }
}
