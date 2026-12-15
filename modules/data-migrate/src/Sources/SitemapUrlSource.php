<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Sources;

use Rake\DataSource\SitemapDataSource;
use Modules\DataMigrate\Contracts\UrlSourceInterface;

/**
 * Strategy: collect URLs from sitemaps (plain <urlset> or sitemap index)
 * using the rake-php SitemapDataSource.
 */
final class SitemapUrlSource implements UrlSourceInterface
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    public function urls(): array
    {
        $dataSource = new SitemapDataSource($this->config);
        $items = $dataSource->fetch();

        $urls = [];
        foreach ($items as $item) {
            if (is_array($item) && isset($item['url']) && is_string($item['url'])) {
                $urls[] = $item['url'];
            }
        }

        return array_values(array_unique($urls));
    }

    public function getName(): string
    {
        return 'sitemap';
    }
}
