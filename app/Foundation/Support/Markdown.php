<?php

declare(strict_types=1);

namespace App\Foundation\Support;

/**
 * Markdown renderer that also passes raw HTML through unchanged.
 *
 * Supports: headings, bold/italic, inline code, fenced code blocks,
 * links, images, unordered/ordered lists, blockquotes, horizontal rules,
 * paragraphs and line breaks. Any line that is already HTML (starts with
 * a tag or is a block-level element) is emitted verbatim so that mixed
 * markdown + HTML content renders correctly.
 */
class Markdown
{
    public static function render(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Content tokens ([slider:slug]…) → HTML trước khi parse markdown,
        // để output block-level pass through nguyên vẹn.
        $text = \App\Support\ContentTokens::process($text);
        $lines = explode("\n", $text);
        $out = [];
        $i = 0;
        $n = count($lines);

        while ($i < $n) {
            $line = $lines[$i];

            // Fenced code block ```lang
            if (preg_match('/^```([\w-]*)\s*$/', $line, $m)) {
                $lang = $m[1];
                $buf = [];
                $i++;
                while ($i < $n && !preg_match('/^```\s*$/', $lines[$i])) {
                    $buf[] = $lines[$i];
                    $i++;
                }
                $i++; // skip closing ```
                $code = htmlspecialchars(implode("\n", $buf), ENT_QUOTES);
                $cls = $lang !== '' ? ' class="language-' . htmlspecialchars($lang, ENT_QUOTES) . '"' : '';
                $out[] = '<pre><code' . $cls . '>' . $code . '</code></pre>';
                continue;
            }

            // Blank line
            if (trim($line) === '') {
                $i++;
                continue;
            }

            // Raw HTML block (starts with a tag) — pass through verbatim.
            if (preg_match('/^\s*<(\/?)([a-zA-Z][\w-]*)\b[^>]*>/', $line)) {
                $out[] = $line;
                $i++;
                continue;
            }

            // Heading
            if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
                $lvl = strlen($m[1]);
                $out[] = '<h' . $lvl . '>' . self::inline($m[2]) . '</h' . $lvl . '>';
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^\s*([-*_])\1{2,}\s*$/', $line)) {
                $out[] = '<hr/>';
                $i++;
                continue;
            }

            // Blockquote
            if (preg_match('/^>\s?(.*)$/', $line, $m)) {
                $buf = [$m[1]];
                $i++;
                while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $m2)) {
                    $buf[] = $m2[1];
                    $i++;
                }
                $out[] = '<blockquote>' . self::inline(implode(' ', $buf)) . '</blockquote>';
                continue;
            }

            // Unordered list
            if (preg_match('/^\s*[-*+]\s+(.*)$/', $line)) {
                $buf = [];
                while ($i < $n && preg_match('/^\s*[-*+]\s+(.*)$/', $lines[$i], $m2)) {
                    $buf[] = '<li>' . self::inline($m2[1]) . '</li>';
                    $i++;
                }
                $out[] = '<ul>' . implode('', $buf) . '</ul>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\s*\d+\.\s+(.*)$/', $line)) {
                $buf = [];
                while ($i < $n && preg_match('/^\s*\d+\.\s+(.*)$/', $lines[$i], $m2)) {
                    $buf[] = '<li>' . self::inline($m2[1]) . '</li>';
                    $i++;
                }
                $out[] = '<ol>' . implode('', $buf) . '</ol>';
                continue;
            }

            // Paragraph: gather consecutive non-blank, non-special lines.
            $buf = [$line];
            $i++;
            while ($i < $n) {
                $next = $lines[$i];
                if (trim($next) === ''
                    || preg_match('/^(#{1,6})\s+/', $next)
                    || preg_match('/^```/', $next)
                    || preg_match('/^\s*[-*+]\s+/', $next)
                    || preg_match('/^\s*\d+\.\s+/', $next)
                    || preg_match('/^>\s?/', $next)
                    || preg_match('/^\s*<(\/?)([a-zA-Z][\w-]*)\b[^>]*>/', $next)) {
                    break;
                }
                $buf[] = $next;
                $i++;
            }
            $para = implode("\n", $buf);
            $para = str_replace("\n", '<br/>', $para);
            $out[] = '<p>' . self::inline($para) . '</p>';
        }

        return implode("\n", $out);
    }

    /**
     * Inline markdown: code, images, links, bold, italic.
     * Raw HTML is preserved (not escaped).
     */
    private static function inline(string $t): string
    {
        // Inline code `code`
        $t = preg_replace_callback('/`([^`]+)`/', static fn ($m) => '<code>' . htmlspecialchars($m[1], ENT_QUOTES) . '</code>', $t);

        // Images ![alt](url)
        $t = preg_replace('/!\[([^\]]*)\]\(([^)\s]+)[^)]*\)/', '<img src="$2" alt="$1"/>', $t);

        // Links [text](url)
        $t = preg_replace('/\[([^\]]+)\]\(([^)\s]+)[^)]*\)/', '<a href="$2">$1</a>', $t);

        // Bold **text** or __text__
        $t = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $t);
        $t = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $t);

        // Italic *text* or _text_
        $t = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $t);
        $t = preg_replace('/_([^_]+)_/', '<em>$1</em>', $t);

        return $t;
    }
}