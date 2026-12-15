<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Extraction;

/**
 * Strategy: extract internal links from a fetched HTML page
 * (same rules as the legacy crawler: <a href>, skip anchors / js / mailto / tel).
 */
final class LinkExtractor
{
    /**
     * @param array<string, mixed> $options
     *   - baseUrl (string): base URL for resolving relative hrefs
     *   - allowedDomains (list<string>): if non-empty, only links on these domains are returned
     *
     * @return list<string> absolute URLs, deduplicated, order preserved
     */
    public function extractLinks(string $html, array $options = []): array
    {
        $baseUrl = isset($options['baseUrl']) ? (string) $options['baseUrl'] : null;
        $allowedDomains = isset($options['allowedDomains']) && is_array($options['allowedDomains'])
            ? $options['allowedDomains']
            : [];

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = @$dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        if (!$loaded) {
            return [];
        }

        $urls = [];
        foreach ($dom->getElementsByTagName('a') as $link) {
            /** @var \DOMElement $link */
            $href = $link->getAttribute('href');
            if ($href === '' || str_starts_with($href, '#') || preg_match('#^(javascript|mailto|tel):#i', $href)) {
                continue;
            }

            $absolute = $this->resolveUrl($href, $baseUrl);
            if ($absolute === null || !filter_var($absolute, FILTER_VALIDATE_URL)) {
                continue;
            }

            if (!$this->isAllowed($absolute, $allowedDomains)) {
                continue;
            }

            if (!in_array($absolute, $urls, true)) {
                $urls[] = $absolute;
            }
        }

        return $urls;
    }

    private function resolveUrl(string $href, ?string $baseUrl): ?string
    {
        if (filter_var($href, FILTER_VALIDATE_URL)) {
            return $href;
        }

        if ($baseUrl === null || $baseUrl === '') {
            return null;
        }

        if (str_starts_with($href, '/')) {
            return rtrim($baseUrl, '/') . $href;
        }

        $dir = preg_replace('#/[^/]*$#', '', $baseUrl);
        if (!is_string($dir) || $dir === '') {
            return null;
        }

        return $dir . '/' . ltrim($href, '/');
    }

    /**
     * @param list<string> $allowedDomains
     */
    private function isAllowed(string $url, array $allowedDomains): bool
    {
        if ($allowedDomains === []) {
            return true;
        }

        $host = (string) (parse_url($url, PHP_URL_HOST) ?: '');
        foreach ($allowedDomains as $domain) {
            $domain = strtolower((string) $domain);
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }

        return false;
    }
}
