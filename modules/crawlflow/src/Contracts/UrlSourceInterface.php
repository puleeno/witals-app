<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Contracts;

interface UrlSourceInterface
{
    /**
     * Collect every URL from the source.
     *
     * @return list<string>
     */
    public function urls(): array;

    public function getName(): string;
}
