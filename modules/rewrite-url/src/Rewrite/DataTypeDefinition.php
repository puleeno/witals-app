<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

/**
 * Value object describing ONE data type for the rewrite module: where its
 * objects live, how their own URL is stored, which formats they share, and
 * which action renders them.
 *
 * Any data can attach any URL: a type only needs a definition — a table
 * driver (path/categorized), explicit per-object registrations, custom
 * resolvers, or any combination of them.
 */
final class DataTypeDefinition
{
    /** Row's url column IS the full public path (e.g. category.url). */
    public const KIND_PATH = 'path';

    /** Row's url column is a slug; public path = category.url + slug. */
    public const KIND_CATEGORIZED = 'categorized';

    /** No table driver — objects exist only via explicit registration. */
    public const KIND_EXPLICIT = 'explicit';

    /**
     * @param array<int, array{pattern: string, action: mixed, route: bool}> $formats
     *        Tier-3 common formats; 'route' => false = generation-only.
     * @param mixed $handler default action (formats + object fallback)
     * @param mixed $objectHandler action for tier-2 object matches (null = $handler)
     * @param array<string, mixed> $meta free-form extension data
     */
    public function __construct(
        public readonly string $type,
        public string $table = '',
        public string $pk = 'id',
        public string $kind = self::KIND_EXPLICIT,
        public string $urlColumn = 'url',
        public ?string $categoryTable = null,
        public string $categoryFk = 'id_category',
        public string $categoryPk = 'id_category',
        public string $categoryUrlColumn = 'url',
        public string $activeColumn = 'active',
        public array $formats = [],
        public mixed $handler = null,
        public mixed $objectHandler = null,
        public array $meta = [],
    ) {
    }

    public function objectHandlerAction(): mixed
    {
        return $this->objectHandler ?? $this->handler;
    }

    public function hasTable(): bool
    {
        return $this->table !== '' && $this->kind !== self::KIND_EXPLICIT;
    }

    /**
     * Build a URL from one of the type's formats (tier 3):
     * formatUrl(['cat' => 'cay-gia', 'slug' => 'cay-dua.html'])
     *   -> '/cay-gia/cay-dua.html' using '/{cat}/{slug}'.
     *
     * @param array<string, mixed> $params
     */
    public function formatUrl(array $params = [], ?string $pattern = null): ?string
    {
        $pattern ??= $this->formats[0]['pattern'] ?? null;
        if ($pattern === null) {
            return null;
        }

        $url = preg_replace_callback(
            '/\{(\w+)(?::(?:[^{}]|\{[^{}]*\})+)?\??\}/',
            static function (array $m) use ($params): string {
                $key = $m[1];
                // news details are addressed by slug through the {id} param too.
                $value = $params[$key] ?? ($key === 'id' ? ($params['slug'] ?? null) : null);

                return $value === null ? '' : (string) $value;
            },
            $pattern,
        );

        $url = (string) preg_replace('#/+#', '/', $url);

        return '/' . ltrim($url, '/');
    }
}
