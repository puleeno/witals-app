<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow;

/**
 * Execution context: repository of resources, extracted data,
 * processed results, per-node state, errors and logs.
 */
final class ExecutionContext
{
    /** @var list<array<string, mixed>> */
    private array $repository = [];

    /** @var list<array<string, mixed>> */
    private array $extractedData = [];

    /** @var list<array<string, mixed>> */
    private array $processedResults = [];

    /** @var array<string, array<string, mixed>> */
    private array $nodeStates = [];

    /** @var list<array<string, mixed>> */
    private array $errors = [];

    /** @var list<array<string, mixed>> */
    private array $logs = [];

    private bool $isCompleted = false;

    public function __construct(private readonly FlowConfig $flow) {}

    public function getFlow(): FlowConfig
    {
        return $this->flow;
    }

    public function addResource(array $resource): void
    {
        $this->repository[] = $resource;
    }

    public function addResources(array $resources): void
    {
        $this->repository = array_merge($this->repository, $resources);
    }

    /** @return list<array<string, mixed>> */
    public function getRepository(): array
    {
        return $this->repository;
    }

    /** @return list<array<string, mixed>> */
    public function getExtractedData(): array
    {
        return $this->extractedData;
    }

    /** @return list<array<string, mixed>> */
    public function getProcessedResults(): array
    {
        return $this->processedResults;
    }

    public function addExtractedData(array $dataItem): void
    {
        $this->extractedData[] = $dataItem;
    }

    public function setNodeState(string $nodeId, array $state): void
    {
        $this->nodeStates[$nodeId] = $state;
    }

    public function getNodeState(string $nodeId): ?array
    {
        return $this->nodeStates[$nodeId] ?? null;
    }

    public function addError(string $message, ?string $nodeId = null): void
    {
        $this->errors[] = ['message' => $message, 'node_id' => $nodeId];
    }

    /** @return list<array<string, mixed>> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function addLog(string $message, string $level = 'info', ?string $nodeId = null): void
    {
        $this->logs[] = ['message' => $message, 'level' => $level, 'node_id' => $nodeId];
    }

    /** @return list<array<string, mixed>> */
    public function getLogs(): array
    {
        return $this->logs;
    }

    public function complete(): void
    {
        $this->isCompleted = true;
    }

    public function isCompleted(): bool
    {
        return $this->isCompleted;
    }

    /**
     * @return array{completed: bool, repository_count: int, extracted_count: int, processed_count: int, errors: list, logs: list}
     */
    public function getResult(): array
    {
        return [
            'completed' => $this->isCompleted,
            'repository_count' => count($this->repository),
            'extracted_count' => count($this->extractedData),
            'processed_count' => count($this->processedResults),
            'errors' => $this->errors,
            'logs' => $this->logs,
        ];
    }
}
