<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Stores;

use Cycle\Database\DatabaseInterface;
use Modules\DataMigrate\Contracts\DataStoreInterface;

/**
 * Strategy store: writes through the new architecture Cycle ORM DBAL
 * (MySQL or Postgres driver), upsert keyed by url.
 */
final class CycleDatabaseStore implements DataStoreInterface
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $table,
    ) {}

    public function save(string $url, ?string $html, ?string $content, array $meta = []): bool
    {
        $row = [
            'url' => $url,
            'html' => $html,
            'content' => $content,
            'status' => (string) ($meta['status'] ?? 'ok'),
            'http_status' => isset($meta['http_status']) ? (int) $meta['http_status'] : null,
            'source' => $meta['source'] ?? null,
            'fetched_at' => $meta['fetched_at'] ?? null,
            'created_at' => $meta['created_at'] ?? null,
            'updated_at' => $meta['updated_at'] ?? null,
        ];

        $query = $this->db->insert($this->table);
        $query->values([$row]);
        $query->onConflict('url');
        $query->run();

        return true;
    }
}
