<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow\Executors;

use Modules\CrawlFlow\Contracts\DataStoreInterface;
use Modules\CrawlFlow\Contracts\NodeExecutorInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\NodeResult;

/**
 * Processor node executor: save extracted data to the target store
 * (e.g. the `data_migrate` / `crawlflow` tables).
 */
final class ProcessorNodeExecutor implements NodeExecutorInterface
{
    public function __construct(private readonly ?DataStoreInterface $store = null) {}

    public function execute(array $node, ExecutionContext $context): NodeResult
    {
        $store = $this->store ?? throw new \RuntimeException('Processor node requires a DataStoreInterface');

        $processed = [];
        foreach ($context->getExtractedData() as $dataItem) {
            $url = $dataItem['url'] ?? null;
            if (!is_string($url)) {
                continue;
            }

            $html = isset($dataItem['html']) ? (string) $dataItem['html'] : null;
            $content = $html;

            $meta = [
                'status' => 'ok',
                'http_status' => 200,
                'source' => 'processor',
                'fetched_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $ok = $store->save($url, $html, $content, $meta);
            $processed[] = ['url' => $url, 'status' => $ok ? 'saved' : 'failed'];
        }

        return NodeResult::success($processed);
    }

    public function supports(string $nodeType): bool
    {
        return $nodeType === 'processor';
    }
}
