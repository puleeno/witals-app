<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

use Modules\RewriteUrl\Contracts\RewriteResolverInterface;

/**
 * Facade over the rewrite registries — the public API of the module.
 *
 * Any data attaches any URL:
 *
 *   // Declare a data type (Builder)
 *   Rewrite::type('product')->table('product')->pk('id_product')
 *       ->slugColumn('url')->category('category', 'id_category')
 *       ->handler([ProductController::class, 'show'])->build();
 *
 *   // Give one object its own URL (tier 2, beats every format)
 *   Rewrite::object('product', 299, '/khuyen-mai/cay-dua');
 *
 *   // Resolve a request path / generate a URL
 *   $match = Rewrite::resolve('/cay-gia/cay-dua.html');
 *   $url   = Rewrite::url('product', 299);
 */
final class Rewrite
{
    public static function type(string $type): DataTypeBuilder
    {
        return new DataTypeBuilder($type, self::objects(), self::types());
    }

    /**
     * Register one object's own URL (tier 2). Multiple registrations per
     * object are allowed — every path becomes an alias of that object.
     *
     * @param mixed $handler action override (default: data type handler)
     * @param array<string, mixed> $meta extra params/row data
     */
    public static function object(
        string $type,
        ?int $id,
        string $path,
        mixed $handler = null,
        array $meta = [],
        ?string $alias = null,
        ?string $slug = null,
        ?string $category = null,
    ): void {
        self::objects()->registerObject($type, $id, $path, $handler, $meta, $alias, $slug, $category);
    }

    /** Plug a custom tier-2 resolution strategy into the chain. */
    public static function resolver(RewriteResolverInterface $resolver, ?int $priority = null): void
    {
        self::objects()->addResolver($resolver, $priority);
    }

    public static function resolve(string $path): ?RewriteMatch
    {
        return self::objects()->resolve($path);
    }

    /**
     * Public URL of an object by row or id; stored URL wins, datatype
     * format is the fallback.
     *
     * @param array<string, mixed>|int $object
     * @param array<string, mixed> $params
     */
    public static function url(string $type, array|int $object, array $params = []): ?string
    {
        return self::generator()->url($type, $object, $params);
    }

    public static function objects(): ObjectUrlRegistry
    {
        return app()->make(ObjectUrlRegistry::class);
    }

    public static function types(): DataTypeRegistry
    {
        return app()->make(DataTypeRegistry::class);
    }

    public static function generator(): UrlGenerator
    {
        return app()->make(UrlGenerator::class);
    }
}
