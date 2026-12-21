<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Builder;

/**
 * Renders the Embroidery Context Builder HTML shell via PHP,
 * rewriting asset URLs to local PHP-served static assets and
 * hydrating the EmbroideryConcept JS API payload.
 */
final class BuilderShellRenderer
{
    public function renderIndex(string $indexFile, BuilderContext $context): string
    {
        $html = (string) file_get_contents($indexFile);
        $html = $this->rewriteAssetUrls($html, $context->assetBaseUrl);

        $payloadJson = json_encode(
            $context->toConceptPayload(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $initialPageJson = json_encode($context->templateId, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES);

        $injection = <<<HTML
  <script src="/embroidery-concept.js"></script>
  <script>
    window.__BUILDER_INITIAL_PAGE__ = {$initialPageJson};
    window.__EMBROIDERY_PAYLOAD__ = {$payloadJson};
    if (window.EmbroideryConcept && typeof window.EmbroideryConcept.ingest === 'function') {
      window.EmbroideryConcept.ingest(window.__EMBROIDERY_PAYLOAD__);
    }
  </script>
HTML;

        $count = 0;
        $html = str_ireplace('</head>', $injection . "\n</head>", $html, $count);
        if ($count === 0) {
            $html .= $injection;
        }

        return $html;
    }

    public function renderPreview(string $previewFile, string $assetBaseUrl = '/builder-assets'): string
    {
        $html = (string) file_get_contents($previewFile);
        return $this->rewriteAssetUrls($html, $assetBaseUrl);
    }

    private function rewriteAssetUrls(string $html, string $assetBaseUrl): string
    {
        $base = rtrim($assetBaseUrl, '/');
        // Rewrite href="/..." and src="/..." for builder assets, excluding // (protocol-relative) and /api/
        $html = preg_replace(
            '/(href|src)=(["\'])\/(?!\/|api\/|embroidery-concept\.js)([^"\']*)\2/i',
            '$1=$2' . $base . '/$3$2',
            $html
        ) ?? $html;

        return $html;
    }
}
