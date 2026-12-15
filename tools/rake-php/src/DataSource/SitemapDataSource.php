<?php

namespace Rake\DataSource;

use Rake\Contracts\DataSource\DataSourceInterface;
use Rake\Contracts\Http\HttpClientInterface;
use RuntimeException;

/**
 * Sitemap Data Source
 *
 * Fetches sitemap XML document(s) from the old web and extracts every
 * <url><loc> into raw data items: ['url' => 'https://...'].
 *
 * Supports:
 *  - plain <urlset> sitemaps
 *  - sitemap index (<sitemapindex>) with child sitemaps
 */
class SitemapDataSource extends AbstractDataSource
{
    /** @var HttpClientInterface|null */
    protected $httpClient;

    public function fetch(): array
    {
        $sitemapUrls = $this->getConfigValue('sitemap_urls');
        if (empty($sitemapUrls)) {
            $baseUrl = $this->getConfigValue('base_url');
            if (empty($baseUrl)) {
                throw new RuntimeException('base_url is required for SitemapDataSource');
            }
            $sitemapPath = (string) ($this->getConfigValue('sitemap_path', '/sitemap.xml'));
            $sitemapUrls = [rtrim($baseUrl, '/') . $sitemapPath];
        }

        $items = [];
        $seen = [];
        foreach ($sitemapUrls as $sitemapUrl) {
            foreach ($this->extractUrls((string) $sitemapUrl) as $url) {
                if (!isset($seen[$url])) {
                    $seen[$url] = true;
                    $items[] = ['url' => $url];
                }
            }
        }

        return $items;
    }

    /**
     * Extract all <loc> URLs from a sitemap (or sitemap index).
     *
     * @return array<int, string>
     */
    public function extractUrls(string $sitemapUrl): array
    {
        $xml = $this->fetchString($sitemapUrl);
        $doc = @simplexml_load_string($xml);
        if ($doc === false) {
            throw new RuntimeException("Failed to parse sitemap XML: {$sitemapUrl}");
        }

        $urls = [];
        $rootName = $doc->getName();
        if ($rootName === 'urlset') {
            foreach ($doc->url as $urlNode) {
                $loc = (string) ($urlNode->loc ?? '');
                if ($loc !== '') {
                    $urls[] = $loc;
                }
            }
            return $urls;
        }

        if ($rootName === 'sitemapindex') {
            foreach ($doc->sitemap as $sitemapNode) {
                $childUrl = (string) ($sitemapNode->loc ?? '');
                if ($childUrl === '') {
                    continue;
                }
                foreach ($this->extractUrls($childUrl) as $childUrl2) {
                    $urls[] = $childUrl2;
                }
            }
        }

        return $urls;
    }

    public function getType(): string
    {
        return 'sitemap';
    }

    public function validate(): bool
    {
        $baseUrl = $this->getConfigValue('base_url');
        if (empty($baseUrl) && empty($this->getConfigValue('sitemap_urls'))) {
            return false;
        }

        return true;
    }

    private function fetchString(string $url): string
    {
        $httpClient = $this->getHttpClient();
        $response = $httpClient->get($url, ['timeout' => (int) ($this->getConfigValue('timeout', 30))]);
        $body = $response->getBody();
        if (!is_string($body) || $body === '') {
            throw new RuntimeException("Empty response for sitemap: {$url}");
        }

        return $body;
    }

    private function getHttpClient(): HttpClientInterface
    {
        if (!empty($this->config['http_client'])) {
            return $this->config['http_client'];
        }

        if ($this->httpClient === null) {
            $this->httpClient = new \Rake\Http\SymfonyHttpClientAdapter();
        }

        return $this->httpClient;
    }
}
