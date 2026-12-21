<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery;

use App\Foundation\Context\RenderContext;
use App\Foundation\Context\RenderContextResolver;

class BuilderTemplateResolver
{
    public static function fromPath(?string $path = null): string
    {
        $resolver = null;
        try {
            if (class_exists(RenderContextResolver::class)) {
                // RenderContextResolver needs DBAL; try container.
                if (function_exists('app')) {
                    $resolver = app(RenderContextResolver::class);
                }
            }
        } catch (\Throwable) {
            $resolver = null;
        }

        $ctx = null;
        if ($resolver instanceof RenderContextResolver) {
            try {
                $ctx = $resolver->resolve($path);
            } catch (\Throwable) {
                $ctx = null;
            }
        }

        return self::fromContext($ctx);
    }

    public static function fromContext(?RenderContext $ctx): string
    {
        $candidates = [];

        if ($ctx instanceof RenderContext) {
            foreach (array_reverse($ctx->layers()) as $layer) {
                $kind = (string) ($layer->kind ?? '');
                $meta = is_array($layer->meta ?? null) ? $layer->meta : [];
                $type = (string) ($meta['type'] ?? '');
                switch ($kind) {
                    case 'home':
                        $candidates[] = 'home';
                        $candidates[] = 'front-page';
                        break;
                    case 'content':
                        if ($type !== '') {
                            $candidates[] = 'single-' . $type;
                        }
                        $candidates[] = 'single';
                        $candidates[] = 'singular';
                        break;
                    case 'product':
                        $candidates[] = 'single-product';
                        $candidates[] = 'single';
                        break;
                    case 'category':
                        $candidates[] = 'category';
                        $candidates[] = 'archive';
                        break;
                    case 'news_listing':
                        $candidates[] = 'archive';
                        $candidates[] = 'home';
                        break;
                    case 'search':
                        $candidates[] = 'search';
                        break;
                }
            }
        }

        $candidates[] = 'index';
        $candidates[] = 'home';

        $seen = [];
        $unique = [];
        foreach ($candidates as $c) {
            if ($c === '' || isset($seen[$c])) {
                continue;
            }
            $seen[$c] = true;
            $unique[] = $c;
        }

        foreach ($unique as $candidate) {
            if (self::pageExists($candidate)) {
                return $candidate;
            }
        }

        return 'home';
    }

    private static function pageExists(string $id): bool
    {
        $app = null;
        try {
            if (function_exists('app')) {
                $app = app();
            }
        } catch (\Throwable) {
            $app = null;
        }
        $basePath = '';
        if ($app && method_exists($app, 'basePath')) {
            $basePath = (string) $app->basePath('');
        } else {
            $basePath = dirname(__DIR__, 3);
        }

        $dataDir = (string) (getenv('EMBROIDERY_DATA_DIR') ?: ($basePath . '/builder/data'));
        if (is_file($dataDir . '/' . $id . '.page.json')) {
            return true;
        }

        $storeFile = $dataDir . '/store.json';
        if (is_file($storeFile)) {
            try {
                $raw = json_decode((string) file_get_contents($storeFile), true);
                if (is_array($raw) && isset($raw['pages']) && is_array($raw['pages'])) {
                    foreach ($raw['pages'] as $entry) {
                        if (is_array($entry)) {
                            if (isset($entry[0]) && (string) $entry[0] === $id) {
                                return true;
                            }
                            if (isset($entry['id']) && (string) $entry['id'] === $id) {
                                return true;
                            }
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }
}
