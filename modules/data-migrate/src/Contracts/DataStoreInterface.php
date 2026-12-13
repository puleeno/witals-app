<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Contracts;

interface DataStoreInterface
{
    /**
     * Upsert a migrated record keyed by $url.
     *
     * @param array<string, mixed> $meta
     * @return bool True on success.
     */
    public function save(string $url, ?string $html, ?string $content, array $meta = []): bool;
}
