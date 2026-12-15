<?php

declare(strict_types=1);

namespace App\Http\Routing;

/**
 * Fallthrough sentinel — an action returns this instance to tell the
 * dispatcher "no match at my priority tier, continue with the next tier".
 *
 * Used by the rewrite-url module: the object tier catches every GET path,
 * resolves per-object URLs from the database, and falls through to the
 * datatype-format tier (and finally the 404 tier) when nothing matches.
 */
final class Fallthrough
{
    private static ?self $instance = null;

    private function __construct()
    {
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }
}
