<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow;

use Modules\CrawlFlow\Contracts\NodeExecutorInterface;

/**
 * Flow executor: runs node stages in order
 * (start, reception, navigation, worker, extractor, processor, completion).
 */
final class FlowExecutor
{
    public function __construct(private readonly NodeRegistry $nodeRegistry) {}

    /**
     * @throws \RuntimeException When the flow has a critical validation error.
     */
    public function execute(FlowConfig $flow): ExecutionContext
    {
        $errors = $flow->validate();
        $hasCritical = false;
        foreach ($errors as $error) {
            if (str_contains($error, 'start node')) {
                $hasCritical = true;
            }
        }

        if ($hasCritical) {
            throw new \RuntimeException('Flow validation failed: ' . implode(', ', $errors));
        }

        $context = new ExecutionContext($flow);
        foreach ($errors as $error) {
            $context->addError($error);
        }

        try {
            $this->executeNodesByType($context, $flow->getNodesByType('start'));
            $this->executeNodesByType($context, $flow->getNodesByType('reception'));
            $this->executeNodesByType($context, array_merge(
                $flow->getNodesByType('click'),
                $flow->getNodesByType('loop'),
            ));
            $this->executeNodesByType($context, $flow->getNodesByType('worker'));
            $this->executeNodesByType($context, array_merge(
                $flow->getNodesByType('html-data-extractor'),
                $flow->getNodesByType('csv-extractor'),
                $flow->getNodesByType('json-extractor'),
                $flow->getNodesByType('xml-extractor'),
                $flow->getNodesByType('mysql-extractor'),
            ));
            $this->executeNodesByType($context, $flow->getNodesByType('processor'));

            $context->complete();
            $context->addLog('Flow execution completed successfully', 'info');
        } catch (\Throwable $e) {
            $context->addError('Flow execution failed: ' . $e->getMessage());
            $context->addLog('Flow execution failed: ' . $e->getMessage(), 'error');
        }

        return $context;
    }

    /**
     * @param list<array<string, mixed>> $nodes
     */
    private function executeNodesByType(ExecutionContext $context, array $nodes): void
    {
        foreach ($nodes as $node) {
            $this->executeNode($node, $context);
        }
    }

    private function executeNode(array $node, ExecutionContext $context): void
    {
        $nodeType = $node['type'] ?? 'unknown';
        $nodeId = $node['id'] ?? 'unknown';

        $context->addLog("Executing node: {$nodeId} (type: {$nodeType})", 'info');

        $executor = $this->nodeRegistry->getExecutor($nodeType);
        if ($executor === null) {
            $context->addError("No executor found for node type: {$nodeType}", $nodeId);

            return;
        }

        try {
            $result = $executor->execute($node, $context);

            if ($result->isSuccess()) {
                $context->addLog("Node {$nodeId} executed successfully", 'info');
                $this->processNodeOutput($node, $result, $context);
            } else {
                $context->addError("Node {$nodeId} failed: " . (string) $result->getError(), $nodeId);
            }

            $context->setNodeState($nodeId, [
                'success' => $result->isSuccess(),
                'output_count' => count($result->getOutput()),
                'metadata' => $result->getMetadata(),
            ]);
        } catch (\Throwable $e) {
            $context->addError("Node {$nodeId} threw exception: " . $e->getMessage(), $nodeId);
        }
    }

    /**
     * @param array<string, mixed> $node
     */
    private function processNodeOutput(array $node, NodeResult $result, ExecutionContext $context): void
    {
        $nodeType = $node['type'] ?? '';
        $nodeId = $node['id'] ?? '';
        $output = $result->getOutput();

        switch ($nodeType) {
            case 'start':
            case 'click':
            case 'loop':
                foreach ($output as $resource) {
                    $resource['source_node_id'] = $nodeId;
                    $context->addResource($resource);
                }
                break;
            case 'html-data-extractor':
            case 'csv-extractor':
            case 'json-extractor':
            case 'xml-extractor':
            case 'mysql-extractor':
                foreach ($output as $dataItem) {
                    $dataItem['extractor_id'] = $nodeId;
                    $context->addExtractedData($dataItem);
                }
                break;
            case 'processor':
                foreach ($output as $resultItem) {
                    $resultItem['processor_id'] = $nodeId;
                    $context->addProcessedResult($resultItem);
                }
                break;
        }
    }
}
