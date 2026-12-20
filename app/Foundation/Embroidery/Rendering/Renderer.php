<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Rendering;

use App\Foundation\Embroidery\Contracts\ElementInterface;
use App\Foundation\Embroidery\Factory\ElementFactory;

class Renderer
{
    /**
     * Render a page's elements array into sections HTML.
     *
     * @param array<int, array<string, mixed>> $elements
     */
    public function renderElements(array $elements): string
    {
        $out = '';
        foreach ($elements as $data) {
            if (!is_array($data)) {
                continue;
            }
            $el = ElementFactory::create($data);
            if ($el instanceof ElementInterface) {
                $out .= $el->render() . "\n";
            }
        }

        return $out;
    }

    /**
     * Render a full Embroidery page JSON into sections HTML.
     *
     * @param array<string, mixed> $page
     */
    public function renderPage(array $page): string
    {
        $elements = is_array($page['elements'] ?? null) ? $page['elements'] : [];

        return $this->renderElements($elements);
    }
}
