<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow;

/**
 * Flow configuration: projectSettings, nodes and edges.
 */
final class FlowConfig
{
    /**
     * @param array<string, mixed> $projectSettings
     * @param list<array<string, mixed>> $nodes
     * @param list<array<string, mixed>> $edges
     */
    public function __construct(
        private readonly array $projectSettings,
        private readonly array $nodes,
        private readonly array $edges,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['nodes']) || !is_array($data['nodes'])) {
            throw new \InvalidArgumentException('Flow configuration must have nodes');
        }

        return new self(
            $data['projectSettings'] ?? [],
            $data['nodes'],
            $data['edges'] ?? [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'projectSettings' => $this->projectSettings,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
        ];
    }

    /** @return array<string, mixed> */
    public function getProjectSettings(): array
    {
        return $this->projectSettings;
    }

    /** @return list<array<string, mixed>> */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getNode(string $nodeId): ?array
    {
        foreach ($this->nodes as $node) {
            if (($node['id'] ?? '') === $nodeId) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getNodesByType(string $type): array
    {
        return array_values(array_filter($this->nodes, fn (array $n) => ($n['type'] ?? '') === $type));
    }

    /** @return list<array<string, mixed>> */
    public function getEdges(): array
    {
        return $this->edges;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEdgesFrom(string $nodeId): array
    {
        return array_values(array_filter($this->edges, fn (array $e) => ($e['source'] ?? '') === $nodeId));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEdgesTo(string $nodeId): array
    {
        return array_values(array_filter($this->edges, fn (array $e) => ($e['target'] ?? '') === $nodeId));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getChildNodes(string $nodeId): array
    {
        $childIds = array_map(fn (array $e) => $e['target'] ?? null, $this->getEdgesFrom($nodeId));

        return array_values(array_filter($this->nodes, fn (array $n) => in_array($n['id'] ?? '', $childIds, true)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getParentNodes(string $nodeId): array
    {
        $parentIds = array_map(fn (array $e) => $e['source'] ?? null, $this->getEdgesTo($nodeId));

        return array_values(array_filter($this->nodes, fn (array $n) => in_array($n['id'] ?? '', $parentIds, true)));
    }

    /**
     * @return list<string>
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->getNodesByType('start'))) {
            $errors[] = 'Flow must have at least one start node';
        }

        if (empty($this->getNodesByType('repository'))) {
            $errors[] = 'Flow must have a repository node';
        }

        $nodeIds = array_map(fn (array $n) => $n['id'] ?? '', $this->nodes);

        foreach ($this->edges as $edge) {
            $source = $edge['source'] ?? '';
            $target = $edge['target'] ?? '';

            if (!in_array($source, $nodeIds, true)) {
                $errors[] = "Edge references non-existent source node: {$source}";
            }

            if (!in_array($target, $nodeIds, true)) {
                $errors[] = "Edge references non-existent target node: {$target}";
            }
        }

        return $errors;
    }
}
