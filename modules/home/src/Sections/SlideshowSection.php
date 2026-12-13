<?php

declare(strict_types=1);

namespace Modules\Home\Sections;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Modules\BannerSlider\Render\SliderRenderer;
use Modules\BannerSlider\Render\SliderRepository;

class SlideshowSection implements SectionInterface
{
    public function __construct(private readonly ?Application $app = null)
    {
    }

    public function getType(): string
    {
        return 'slideshow';
    }

    public function render(array $data, array $context): string
    {
        if ($this->app === null) {
            return '';
        }

        try {
            $db = $this->app->make(DatabaseProviderInterface::class)->database();
            $slug = (string) ($data['slug'] ?? 'trang-chu');
            $slider = (new SliderRepository($db))->findBySlug($slug);
            if ($slider === null || $slider['slides'] === []) {
                return '';
            }

            return (new SliderRenderer())->render($slider['config'], $slider['slides']);
        } catch (\Throwable) {
            return '';
        }
    }
}
