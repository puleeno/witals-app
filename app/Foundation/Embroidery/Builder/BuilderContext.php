<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Builder;

/**
 * Value Object representing the resolved Context Builder state.
 */
final class BuilderContext
{
    public function __construct(
        public readonly string $templateId,
        public readonly string $assetBaseUrl = '/builder-assets',
        public readonly string $apiBaseUrl = '/api',
        public readonly array $initialPageData = [],
    ) {
    }

    /**
     * Export context payload for the EmbroideryConcept JS API.
     */
    public function toConceptPayload(): array
    {
        return [
            'constants' => [
                'CONTEXT' => 'builder',
                'TEMPLATE_ID' => $this->templateId,
                'ASSET_BASE_URL' => $this->assetBaseUrl,
                'API_BASE_URL' => $this->apiBaseUrl,
            ],
            'variables' => [
                'currentPageId' => $this->templateId,
            ],
            'data' => [
                'initialPage' => $this->initialPageData,
            ],
        ];
    }
}
