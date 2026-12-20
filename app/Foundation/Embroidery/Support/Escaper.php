<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Support;

final class Escaper
{
    public static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function safeUrl(mixed $url): string
    {
        $s = trim((string) ($url ?? ''));
        if ($s === '') {
            return '#';
        }
        if (str_starts_with($s, '/') || str_starts_with($s, '#')
            || str_starts_with($s, 'https://') || str_starts_with($s, 'http://')) {
            return $s;
        }

        return '#';
    }

    /** @param array<string, mixed> $settings */
    public static function visibilityClasses(array $settings): string
    {
        $parts = [];
        if (!empty($settings['hide_desktop'])) {
            $parts[] = 'emb-hide-desktop';
        }
        if (!empty($settings['hide_tablet'])) {
            $parts[] = 'emb-hide-tablet';
        }
        if (!empty($settings['hide_mobile'])) {
            $parts[] = 'emb-hide-mobile';
        }

        return implode(' ', $parts);
    }

    public static function sanitizeStyleAttr(string $raw): string
    {
        $allowed = ['color', 'background-color', 'text-align', 'font-size', 'font-weight', 'font-style', 'text-decoration'];
        $safe = [];
        foreach (explode(';', $raw) as $decl) {
            $idx = strpos($decl, ':');
            if ($idx === false) {
                continue;
            }
            $prop = strtolower(trim(substr($decl, 0, $idx)));
            $val = trim(substr($decl, $idx + 1));
            if (!in_array($prop, $allowed, true)) {
                continue;
            }
            if ($val === '' || preg_match('/url\s*\(|expression\s*\(|javascript:/i', $val)) {
                continue;
            }
            $safe[] = $prop . ':' . $val;
        }

        return implode(';', $safe);
    }

    public static function sanitizeRichHtml(mixed $input): string
    {
        $raw = (string) ($input ?? '');
        if ($raw === '') {
            return '';
        }
        if (!preg_match('/[<>]/', $raw)) {
            return nl2br(self::esc($raw), false);
        }
        // Convert newlines to <br> for plain text already handled above; for html keep.
        $allowedTags = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'a', 'span', 'div', 'sub', 'sup', 'code', 'pre', 'hr'];
        $voidTags = ['br', 'hr'];

        // Strip dangerous container elements completely
        $stripped = preg_replace('/<(script|style|iframe|object|embed|svg|math|noscript)\b[^>]*>[\s\S]*?<\/\1>/i', '', $raw);
        $stripped = preg_replace('/<!--[\s\S]*?-->/', '', (string) $stripped);

        $result = preg_replace_callback('/<\/?([a-zA-Z0-9-]+)([^>]*)>/', static function (array $m) use ($allowedTags, $voidTags): string {
            $tag = strtolower($m[1]);
            if (!in_array($tag, $allowedTags, true)) {
                return '';
            }
            $isClose = str_starts_with($m[0], '</');
            if ($isClose) {
                return in_array($tag, $voidTags, true) ? '' : '</' . $tag . '>';
            }
            $attrs = $m[2];
            $cleanAttrs = [];
            $hasBlankTarget = false;
            if (preg_match_all('/([a-zA-Z-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/', $attrs, $am, PREG_SET_ORDER)) {
                foreach ($am as $a) {
                    $name = strtolower($a[1]);
                    $val = $a[2] !== '' ? $a[2] : ($a[3] !== '' ? $a[3] : $a[4]);
                    if ($tag === 'a' && $name === 'href') {
                        $cleanAttrs[] = 'href="' . self::esc(self::safeUrl($val)) . '"';
                    } elseif ($tag === 'a' && $name === 'target' && $val === '_blank') {
                        $hasBlankTarget = true;
                        $cleanAttrs[] = 'target="_blank"';
                    } elseif ($name === 'style') {
                        $cleanStyle = self::sanitizeStyleAttr($val);
                        if ($cleanStyle !== '') {
                            $cleanAttrs[] = 'style="' . self::esc($cleanStyle) . '"';
                        }
                    }
                }
            }
            if ($tag === 'a' && $hasBlankTarget) {
                $cleanAttrs[] = 'rel="noopener noreferrer"';
            }
            $attrStr = $cleanAttrs !== [] ? ' ' . implode(' ', $cleanAttrs) : '';
            return '<' . $tag . $attrStr . '>';
        }, (string) $stripped);

        return (string) $result;
    }
}
