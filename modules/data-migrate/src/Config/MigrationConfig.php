<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Config;

final class MigrationConfig
{
    public function __construct(
        public readonly string $baseUrl,
        public readonly string $source,
        public readonly ?string $urlsFile,
        public readonly string $store,
        public readonly ?int $maxPages,
    ) {}

    public static function fromEnv(array $options = []): self
    {
        $baseUrl = isset($options['baseUrl']) && $options['baseUrl'] !== ''
            ? (string) $options['baseUrl']
            : ((getenv('MIGRATE_BASE_URL') ?: 'https://xanhvina.com'));

        $source = isset($options['source']) && $options['source'] !== ''
            ? (string) $options['source']
            : ((getenv('MIGRATE_SOURCE') ?: 'sitemap'));

        $urlsFile = null;
        if (isset($options['urlsFile']) && $options['urlsFile'] !== '') {
            $urlsFile = (string) $options['urlsFile'];
        } elseif (getenv('MIGRATE_URLS_FILE')) {
            $urlsFile = (string) getenv('MIGRATE_URLS_FILE');
        }

        $store = isset($options['store']) && $options['store'] !== ''
            ? (string) $options['store']
            : ((getenv('MIGRATE_STORE') ?: 'cycle'));

        $maxPages = null;
        if (isset($options['maxPages'])) {
            $maxPages = (int) $options['maxPages'];
        } elseif (getenv('MIGRATE_MAX_PAGES')) {
            $maxPages = (int) getenv('MIGRATE_MAX_PAGES');
        }

        return new self($baseUrl, $source, $urlsFile, $store, $maxPages);
    }

    public function validate(): void
    {
        if (!in_array($this->source, ['sitemap', 'urls-file'], true)) {
            throw new \InvalidArgumentException("Unknown source '{$this->source}' (expected 'sitemap' or 'urls-file')");
        }

        if ($this->source === 'urls-file' && ($this->urlsFile === null || $this->urlsFile === '')) {
            throw new \InvalidArgumentException("Source 'urls-file' requires --urls-file");
        }

        if (!in_array($this->store, ['cycle', 'pdo'], true)) {
            throw new \InvalidArgumentException("Unknown store '{$this->store}' (expected 'cycle' or 'pdo')");
        }
    }
}
