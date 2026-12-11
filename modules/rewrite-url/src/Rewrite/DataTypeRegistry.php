<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

/**
 * Tier-3 registry: one DataTypeDefinition per data type. Formats are
 * registered as real routes at PRIORITY_DATATYPE by the provider, and serve
 * URL generation when an object has no stored URL of its own.
 */
final class DataTypeRegistry
{
    /** @var array<string, DataTypeDefinition> */
    private array $definitions = [];

    public function registerDefinition(DataTypeDefinition $definition): void
    {
        $this->definitions[$definition->type] = $definition;
    }

    public function has(string $type): bool
    {
        return isset($this->definitions[$type]);
    }

    public function definition(string $type): ?DataTypeDefinition
    {
        return $this->definitions[$type] ?? null;
    }

    /** @return array<string, DataTypeDefinition> */
    public function all(): array
    {
        return $this->definitions;
    }

    public function handlerFor(string $type): mixed
    {
        return $this->definitions[$type]?->handler;
    }

    public function objectHandlerFor(string $type): mixed
    {
        return $this->definitions[$type]?->objectHandlerAction();
    }

    /** @return array<int, array{pattern: string, action: mixed, route: bool}> */
    public function formatsFor(string $type): array
    {
        return $this->definitions[$type]?->formats ?? [];
    }

    /**
     * Build a URL from the type's first format (see DataTypeDefinition).
     *
     * @param array<string, mixed> $params
     */
    public function urlFor(string $type, array $params = [], ?string $pattern = null): ?string
    {
        return $this->definitions[$type]?->formatUrl($params, $pattern);
    }
}
