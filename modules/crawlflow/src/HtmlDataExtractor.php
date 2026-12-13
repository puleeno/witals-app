<?php

declare(strict_types=1);

namespace Modules\CrawlFlow;

/**
 * Extracts structured data from a SimpleBlog-like HTML page.
 * Supports: title, content, excerpt, author, date, images, categories.
 */
final class HtmlDataExtractor
{
    /**
     * @return array<string, mixed>
     */
    public function extract(string $html): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = @$dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        if (!$loaded) {
            return ['url' => null, 'error' => 'failed to parse html'];
        }

        $title = $this->getTitle($dom);
        $content = $this->getContent($dom);
        $excerpt = $this->getExcerpt($dom);
        $author = $this->getAuthor($dom);
        $date = $this->getDate($dom);
        $images = $this->getImages($dom);
        $categories = $this->getCategories($dom);

        return [
            'title' => $title,
            'content' => $content,
            'excerpt' => $excerpt,
            'author' => $author,
            'date' => $date,
            'images' => $images,
            'categories' => $categories,
        ];
    }

    private function getTitle(\DOMDocument $dom): ?string
    {
        $og = $dom->getElementsByTagName('meta');
        foreach ($og as $meta) {
            if (($meta->getAttribute('property') ?? '') === 'og:title') {
                $content = trim($meta->getAttribute('content') ?? '');

                if ($content !== '') {
                    return $content;
                }
            }
        }

        foreach ($dom->getElementsByTagName('title') as $title) {
            $text = trim($title->textContent ?? '');

            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    private function getContent(\DOMDocument $dom): ?string
    {
        foreach (['post-content', 'entry-content', 'content', 'post'] as $class) {
            foreach ($this->elementsWithClass($dom, $class) as $el) {
                $text = trim(preg_replace('/\s+/', ' ', $el->textContent ?? ''));

                if ($text !== '') {
                    return $text;
                }
            }
        }

        foreach ($dom->getElementsByTagName('body') as $body) {
            $text = trim(preg_replace('/\s+/', ' ', $body->textContent ?? ''));

            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    private function getExcerpt(\DOMDocument $dom): ?string
    {
        foreach ($dom->getElementsByTagName('p') as $p) {
            $text = trim(preg_replace('/\s+/', ' ', $p->textContent ?? ''));

            if ($text !== '') {
                return mb_substr($text, 0, 160);
            }
        }

        return null;
    }

    private function getAuthor(\DOMDocument $dom): ?string
    {
        $meta = $dom->getElementsByTagName('meta');
        foreach ($meta as $m) {
            if (($m->getAttribute('name') ?? '') === 'author') {
                $content = trim($m->getAttribute('content') ?? '');

                if ($content !== '') {
                    return $content;
                }
            }
        }

        foreach (['author', 'posted-by'] as $class) {
            foreach ($this->elementsWithClass($dom, $class) as $el) {
                $text = trim($el->textContent ?? '');

                if ($text !== '') {
                    return $text;
                }
            }
        }

        return null;
    }

    private function getDate(\DOMDocument $dom): ?string
    {
        foreach ($dom->getElementsByTagName('time') as $time) {
            $datetime = $time->getAttribute('datetime');
            if ($datetime !== '') {
                return $datetime;
            }
        }

        foreach ($dom->getElementsByTagName('time') as $time) {
            $text = trim(preg_replace('/\s+/', ' ', $time->textContent ?? ''));
            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    /** @return list<string> */
    private function getImages(\DOMDocument $dom): array
    {
        $images = [];
        foreach ($dom->getElementsByTagName('img') as $img) {
            $src = $img->getAttribute('src');
            if ($src !== '' && !in_array($src, $images, true)) {
                $images[] = $src;
            }
        }

        return $images;
    }

    /** @return list<string> */

    /**
     * @return list<\DOMElement>
     */
    private function elementsWithClass(\DOMDocument $dom, string $class): array
    {
        $elements = [];
        foreach ($dom->getElementsByTagName('*') as $el) {
            if (in_array($class, explode(' ', (string) $el->getAttribute('class')), true)) {
                $elements[] = $el;
            }
        }

        return $elements;
    }
    private function getCategories(\DOMDocument $dom): array
    {
        $categories = [];
        foreach ($dom->getElementsByTagName('a') as $a) {
            if (($a->getAttribute('rel') ?? '') === 'tag' || str_starts_with((string) $a->getAttribute('href'), '/category/')) {
                $text = trim($a->textContent ?? '');
                if ($text !== '' && !in_array($text, $categories, true)) {
                    $categories[] = $text;
                }
            }
        }

        return $categories;
    }
}
