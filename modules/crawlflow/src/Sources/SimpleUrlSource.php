<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Sources;

use Modules\CrawlFlow\Contracts\UrlSourceInterface;

/**
 * Strategy: URLs from a plain array.
 */
final class SimpleUrlSource implements UrlSourceInterface
{
    /** @param list<string> $urls */
    public function __construct(private readonly array $urls) {}

    public function urls(): array
    {
        return $this->urls;
    }

    public function getName(): string
    {
        return 'url';
    }
}
