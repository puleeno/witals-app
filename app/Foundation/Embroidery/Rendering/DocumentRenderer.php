<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Rendering;

use App\Foundation\Embroidery\Support\Escaper;

class DocumentRenderer
{
    public function __construct(private readonly Renderer $renderer = new Renderer())
    {
    }

    /**
     * @param array<string, mixed> $page
     */
    public function render(array $page): string
    {
        $title = (string) ($page['title'] ?? 'Page');
        $settings = is_array($page['settings'] ?? null) ? $page['settings'] : [];
        $bg = (string) ($settings['page_background'] ?? '#ffffff');
        $sectionsHtml = $this->renderer->renderPage($page);

        $adminBar = '';
        try {
            $site = \app(\App\Foundation\Site\SiteContext::class);
            $adminBar = $site->adminBar();
        } catch (\Throwable) {
            $adminBar = '';
        }

        // Collect JS payload from elements + page-level settings.
        $elements = is_array($page['elements'] ?? null) ? $page['elements'] : [];
        $elementObjects = [];
        foreach ($elements as $data) {
            if (is_array($data)) {
                $elementObjects[] = \App\Foundation\Embroidery\Factory\ElementFactory::create($data);
            }
        }
        $collected = \App\Foundation\Embroidery\Support\JsInjector::collect($elementObjects);
        $payload = \App\Foundation\Embroidery\Support\JsInjector::mergePage($page, $collected);

        $lines = [];
        $lines[] = '<!DOCTYPE html>';
        $lines[] = '<html lang="en">';
        $lines[] = '<head>';
        $lines[] = '  <meta charset="utf-8" />';
        $lines[] = '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />';
        $lines[] = '  <title>' . Escaper::esc($title) . '</title>';
        $lines[] = '  <link rel="stylesheet" href="/assets/lib/eicons/css/embroidery-icons.min.css" />';
        $lines[] = '  <link rel="stylesheet" href="/assets/lib/font-awesome/css/font-awesome.min.css" />';
        $lines[] = '  <script src="/embroidery-concept.js"></script>';
        $lines[] = '  <style>';
        $lines[] = '    *, *::before, *::after { box-sizing: border-box; }';
        $lines[] = "    body { margin: 0; font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: " . Escaper::esc($bg) . "; color: #55595c; }";
        $lines[] = '    .emb-richtext p { margin: 0 0 0.7em; }';
        $lines[] = '    @media (min-width: 1025px) { .emb-hide-desktop { display: none !important; } }';
        $lines[] = '    @media (min-width: 768px) and (max-width: 1024px) { .emb-hide-tablet { display: none !important; } }';
        $lines[] = '    @media (max-width: 767px) { .emb-hide-mobile { display: none !important; } .embroidery-column { flex: 0 0 100% !important; max-width: 100% !important; } }';
        $lines[] = '  </style>';
        $lines[] = '</head>';
        $lines[] = '<body>';
        if ($adminBar !== '') {
            $lines[] = $adminBar;
        }
        $lines[] = '<main>';
        $lines[] = $sectionsHtml;
        $lines[] = '</main>';
        $lines[] = \App\Foundation\Embroidery\Support\JsInjector::renderScript($payload);
        $lines[] = '</body>';
        $lines[] = '</html>';

        return implode("\n", $lines);
    }
}
