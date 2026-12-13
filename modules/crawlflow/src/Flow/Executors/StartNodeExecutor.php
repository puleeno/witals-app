<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow\Executors;

use Modules\CrawlFlow\Contracts\NodeExecutorInterface;
use Modules\CrawlFlow\Contracts\UrlSourceInterface;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\NodeResult;
use Modules\CrawlFlow\Sources\SimpleUrlSource;
use Modules\CrawlFlow\Sources\SitemapUrlSource;
use Modules\CrawlFlow\Sources\UrlsFileUrlSource;

/**
 * Start node executor: collect URLs from the node config
 * (urls / source: sitemap | urls-file | url) and emit them as resources.
 */
final class StartNodeExecutor implements NodeExecutorInterface
{
    public function __construct(private readonly ?UrlSourceInterface $urlSource = null) {}

    public function execute(array $node, ExecutionContext $context): NodeResult
    {
        $urls = $this->collectUrls($node);
        $resources = [];
        foreach ($urls as $url) {
            $resources[] = ['url' => $url, 'html' => null, 'content' => null, 'status' => 'pending'];
        }

        return NodeResult::success($resources);
    }

    /**
     * @param array<string, mixed> $node
     * @return list<string>
     */
    public function collectUrls(array $node): array
    {
        if (!empty($node['urls']) && is_array($node['urls'])) {
            return array_values(array_unique(array_map('strval', $node['urls'])));
        }

        $source = $node['source'] ?? null;
        if ($source === null) {
            throw new \InvalidArgumentException('Start node requires "urls" or "source"');
        }

        switch ($source) {
            case 'url':
                if (!isset($node['url'])) {
                    throw new \InvalidArgumentException('Start node with source "url" requires "url"');
                }

                return [(string) $node['url']];
            case 'sitemap':
                $config = [
                    'base_url' => (string) ($node['base_url'] ?? 'https://xanhvina.com'),
                    'sitemap_path' => (string) ($node['sitemap_path'] ?? '/sitemap.xml'),
                    'timeout' => 30,
                ];

                $urlSource = $this->urlSource($config);

                return $urlSource->urls();
            case 'urls-file':
                if (!isset($node['file'])) {
                    throw new \InvalidArgumentException('Start node with source "urls-file" requires "file"');
                }

                return (new UrlsFileUrlSource((string) $node['file']))->urls();
            default:
                throw new \InvalidArgumentException("Unknown source: {$source}");
        }
    }

    private function urlSource(array $config): UrlSourceInterface
    {
        if (isset($this->urlSource)) {
            return $this->urlSource;
        }

        return new SitemapUrlSource($config);
    }

    public function supports(string $nodeType): bool
    {
        return $nodeType === 'start';
    }
}
