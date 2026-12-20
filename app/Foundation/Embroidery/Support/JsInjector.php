<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Support;

use App\Foundation\Embroidery\Contracts\ElementInterface;
use App\Foundation\Embroidery\Contracts\JsInjectable;

final class JsInjector
{
    /**
     * Recursively collect JS payload from elements.
     *
     * @param array<int, ElementInterface> $elements
     * @return array{constants: array<string,mixed>, variables: array<string,mixed>, data: array<string,mixed>, widgets: array<string,mixed>}
     */
    public static function collect(array $elements): array
    {
        $payload = [
            'constants' => [],
            'variables' => [],
            'data' => [],
            'widgets' => [],
        ];

        foreach ($elements as $el) {
            if ($el instanceof JsInjectable) {
                foreach ($el->getJsConstants() as $k => $v) {
                    $payload['constants'][$k] = $v;
                }
                foreach ($el->getJsVariables() as $k => $v) {
                    $payload['variables'][$k] = $v;
                }
                foreach ($el->getJsData() as $k => $v) {
                    $payload['data'][$k] = $v;
                }
            }
            foreach ($el->getChildren() as $child) {
                $sub = self::collect([$child]);
                foreach (['constants', 'variables', 'data', 'widgets'] as $bucket) {
                    foreach ($sub[$bucket] as $k => $v) {
                        $payload[$bucket][$k] = $v;
                    }
                }
            }
        }

        return $payload;
    }

    /**
     * Merge page-level payload (settings.js_constants etc.) into collected.
     *
     * @param array<string, mixed> $page
     * @param array<string, mixed> $collected
     * @return array<string, mixed>
     */
    public static function mergePage(array $page, array $collected): array
    {
        $settings = is_array($page['settings'] ?? null) ? $page['settings'] : [];
        $constants = is_array($settings['js_constants'] ?? null) ? $settings['js_constants'] : (is_array($page['js_constants'] ?? null) ? $page['js_constants'] : []);
        $variables = is_array($settings['js_variables'] ?? null) ? $settings['js_variables'] : (is_array($page['js_variables'] ?? null) ? $page['js_variables'] : []);
        $data = is_array($settings['js_data'] ?? null) ? $settings['js_data'] : (is_array($page['js_data'] ?? null) ? $page['js_data'] : []);
        $widgets = is_array($settings['js_widgets'] ?? null) ? $settings['js_widgets'] : (is_array($page['js_widgets'] ?? null) ? $page['js_widgets'] : []);

        foreach ($constants as $k => $v) {
            $collected['constants'][$k] = $v;
        }
        foreach ($variables as $k => $v) {
            $collected['variables'][$k] = $v;
        }
        foreach ($data as $k => $v) {
            $collected['data'][$k] = $v;
        }
        foreach ($widgets as $k => $v) {
            $collected['widgets'][$k] = $v;
        }

        return $collected;
    }

    /** Render inline script injecting payload into window.__EMBROIDERY_PAYLOAD__ and calling Embroidery.ingest. */
    public static function renderScript(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = '{}';
        }

        $lines = [];
        $lines[] = '<script>';
        $lines[] = 'window.__EMBROIDERY_PAYLOAD__ = ' . $json . ';';
        $lines[] = 'if (window.Embroidery && typeof window.Embroidery.ingest === "function") { window.Embroidery.ingest(window.__EMBROIDERY_PAYLOAD__); }';
        $lines[] = '</script>';

        return implode("\n", $lines);
    }
}
