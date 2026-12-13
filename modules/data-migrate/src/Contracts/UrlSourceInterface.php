<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Contracts;

interface UrlSourceInterface
{
    /**
     * Collect every URL from the source (sitemap, urls.txt, ...).
     *
     * @return list<string>
     */
    public function urls(): array;

    public function getName(): string;
}
