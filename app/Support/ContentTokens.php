<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Registry cho content token dạng [name:value] trong nội dung bài viết.
 *
 * Foundation (Markdown renderer) không phụ thuộc module nào — module tự
 * đăng ký handler khi boot, ví dụ:
 *
 *   ContentTokens::register('slider', fn (string $slug) => ...);
 *
 * → `[slider:trang-chu]` trong body được thay bằng HTML render của slider.
 */
final class ContentTokens
{
    /** @var array<string, callable(string): string> */
    private static array $handlers = [];

    public static function register(string $name, callable $handler): void
    {
        self::$handlers[$name] = $handler;
    }

    public static function has(string $name): bool
    {
        return isset(self::$handlers[$name]);
    }

    public static function process(string $text): string
    {
        if (self::$handlers === [] || !str_contains($text, '[')) {
            return $text;
        }

        if (!preg_match_all('/\[([A-Za-z0-9_-]+):([^\]]+)\]/', $text, $matches, PREG_SET_ORDER)) {
            return $text;
        }

        foreach ($matches as $m) {
            $name = $m[1];
            if (!isset(self::$handlers[$name])) {
                continue;
            }
            $replacement = (string) \call_user_func(self::$handlers[$name], trim($m[2]));
            $text = str_replace($m[0], $replacement, $text);
        }

        return $text;
    }
}
