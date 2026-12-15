<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Sources;

use Rake\DataSource\UrlListDataSource;
use Modules\DataMigrate\Contracts\UrlSourceInterface;

/**
 * Strategy: import URLs from a urls.txt file (one URL per line).
 */
final class UrlsFileUrlSource implements UrlSourceInterface
{
    public function __construct(private readonly string $file) {}

    public function urls(): array
    {
        $dataSource = new UrlListDataSource(['file' => $this->file, 'name' => 'urls.txt']);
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
        return 'urls-file';
    }
}
