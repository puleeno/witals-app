<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Flow;

/**
 * Node execution result (Null-Object friendly).
 */
final class NodeResult
{
    public function __construct(
        private readonly bool $success,
        private readonly array $output = [],
        private readonly ?string $error = null,
        private readonly array $metadata = [],
    ) {}

    public static function success(array $output = [], array $metadata = []): self
    {
        return new self(true, $output, null, $metadata);
    }

    public static function error(string $error, array $metadata = []): self
    {
        return new self(false, [], $error, $metadata);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    /** @return list<mixed> */
    public function getOutput(): array
    {
        return $this->output;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    /** @return array<string, mixed> */
    public function getMetadata(): array
    {
        return $this->metadata;
    }
}
