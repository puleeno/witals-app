<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Contracts;

use Modules\DataMigrate\Data\FetchResult;

interface PageFetcherInterface
{
    /**
     * Fetch a single URL and return the response.
     */
    public function fetch(string $url): FetchResult;
}
