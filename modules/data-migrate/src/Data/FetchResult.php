<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Data;

final class FetchResult
{
    public function __construct(
        public readonly int $status,
        public readonly ?string $html,
        public readonly ?string $error = null,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
