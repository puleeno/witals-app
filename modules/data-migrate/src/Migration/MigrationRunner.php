<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Migration;

use Modules\DataMigrate\Contracts\DataStoreInterface;
use Modules\DataMigrate\Contracts\PageFetcherInterface;
use Modules\DataMigrate\Contracts\UrlSourceInterface;
use Modules\DataMigrate\Extraction\LinkExtractor;

/**
 * Orchestrates the migration: seed URLs from the source, crawl each page,
 * extract internal links from the HTML (auto-crawl), and store every
 * processed URL with its original HTML / content.
 */
final class MigrationRunner
{
    public function __construct(
        private readonly UrlSourceInterface $source,
        private readonly PageFetcherInterface $fetcher,
        private readonly DataStoreInterface $store,
        private readonly LinkExtractor $linkExtractor,
        private readonly string $baseUrl,
        private readonly int $maxPages,
    ) {}

    /**
     * @return array<string, int> processed / fetched / failed / queued
     */
    public function run(): array
    {
        $queue = $this->source->urls();
        $seen = [];
        $origins = [];
        foreach ($queue as $url) {
            $seen[$url] = true;
            $origins[$url] = $this->source->getName();
        }

        $processed = 0;
        $fetched = 0;
        $failed = 0;
        $allowedDomains = [$this->hostOf($this->baseUrl)];

        while ($queue !== [] && $processed < $this->maxPages) {
            $url = array_shift($queue);
            $processed++;

            $result = $this->fetcher->fetch($url);
            $meta = [
                'source' => $origins[$url] ?? 'unknown',
                'fetched_at' => date('Y-m-d H:i:s'),
            ];

            if ($result->isSuccessful() && $result->html !== null) {
                $fetched++;
                foreach ($this->linkExtractor->extractLinks($result->html, [
                    'baseUrl' => $this->baseUrl,
                    'allowedDomains' => $allowedDomains,
                ]) as $link) {
                    if (!isset($seen[$link])) {
                        $seen[$link] = true;
                        $origins[$link] = 'link';
                        $queue[] = $link;
                    }
                }
                $meta['status'] = 'ok';
                $meta['http_status'] = $result->status;
                $meta['created_at'] = $meta['fetched_at'];
                $meta['updated_at'] = $meta['fetched_at'];
                $this->store->save($url, $result->html, $result->html, $meta);
            } else {
                $failed++;
                $meta['status'] = 'error';
                $meta['http_status'] = $result->status;
                if ($result->error !== null) {
                    $meta['error'] = $result->error;
                }
                $this->store->save($url, null, null, $meta);
            }
        }

        return [
            'processed' => $processed,
            'fetched' => $fetched,
            'failed' => $failed,
            'queued' => count($queue),
        ];
    }

    private function hostOf(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? $host : null;
    }
}
