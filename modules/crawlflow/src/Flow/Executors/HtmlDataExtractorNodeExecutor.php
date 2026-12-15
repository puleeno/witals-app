<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow\Executors;

use Modules\CrawlFlow\Contracts\NodeExecutorInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\NodeResult;
use Modules\CrawlFlow\HtmlDataExtractor;

/**
 * HtmlDataExtractor node executor: extract data from each resource's HTML.
 */
final class HtmlDataExtractorNodeExecutor implements NodeExecutorInterface
{
    public function __construct(private readonly ?HtmlDataExtractor $extractor = null) {}

    public function execute(array $node, ExecutionContext $context): NodeResult
    {
        $extractor = $this->extractor ?? new HtmlDataExtractor();
        $dataItems = [];

        foreach ($context->getRepository() as $resource) {
            $html = $resource['html'] ?? null;
            if (!is_string($html) || $html === '') {
                continue;
            }

            $data = $extractor->extract($html);
            $data['url'] = $resource['url'] ?? null;
            $data['source_node_id'] = $resource['source_node_id'] ?? null;
            $dataItems[] = $data;
        }

        return NodeResult::success($dataItems);
    }

    public function supports(string $nodeType): bool
    {
        return $nodeType === 'html-data-extractor';
    }
}
