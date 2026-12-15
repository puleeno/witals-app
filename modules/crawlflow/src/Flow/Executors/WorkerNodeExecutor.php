<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow\Executors;

use Modules\CrawlFlow\Contracts\NodeExecutorInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\NodeResult;

/**
 * Worker node executor: filter repository resources by the node's rules.
 *
 * Rules format: list of ['field' => string, 'operator' => 'in'|'contains'|'match', 'value' => mixed]
 */
final class WorkerNodeExecutor implements NodeExecutorInterface
{
    /**
     * @param list<array<string, mixed>> $rules
     */
    public function __construct(private readonly array $rules = []) {}

    public function execute(array $node, ExecutionContext $context): NodeResult
    {
        $filtered = [];
        foreach ($context->getRepository() as $resource) {
            if ($this->matches($resource)) {
                $filtered[] = $resource;
            }
        }

        return NodeResult::success($filtered);
    }

    public function supports(string $nodeType): bool
    {
        return $nodeType === 'worker';
    }

    /**
     * @param array<string, mixed> $item
     */
    private function matches(array $item): bool
    {
        foreach ($this->rules as $rule) {
            $field = $rule['field'] ?? null;
            $operator = $rule['operator'] ?? 'match';
            $value = $rule['value'] ?? null;

            if ($field === null || !array_key_exists($field, $item)) {
                return false;
            }

            $actual = $item[$field];

            switch ($operator) {
                case 'in':
                    if (!is_array($value) || !in_array($actual, $value, true)) {
                        return false;
                    }
                    break;
                case 'contains':
                    if (!is_string($actual) || !str_contains($actual, (string) $value)) {
                        return false;
                    }
                    break;
                case 'match':
                    if (!is_string($actual) || !preg_match((string) $value, $actual)) {
                        return false;
                    }
                    break;
                default:
                    return false;
            }
        }

        return true;
    }
}
