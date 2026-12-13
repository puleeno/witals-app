<?php

declare(strict_types=1);

namespace Modules\Home\Sections;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;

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
        $db = $this->app->make(DatabaseProviderInterface::class)->database();

        // Banner slider dùng bảng banners (category slideshow) như legacy.
        $cat = null;
        try {
            $rows = $db->select()->from('categories')
                ->where('is_active', 1)
                ->where('position', 'LIKE', '%:slideshow:%')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->limit(1)
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'category');
            $cat = $rows[0] ?? null;
        } catch (\Throwable) {
            $cat = null;
        }

        $slides = [];
        if ($cat !== null) {
            try {
                $slides = $db->select()->from('banners')
                    ->where('is_active', 1)
                    ->where('image', '!=', '')
                    ->where('category_id', (int) ($cat['id_category'] ?? 0))
                    ->orderBy('sort_order', 'DESC')
                    ->orderBy('title', 'ASC')
                    ->limit(5)
                    ->fetchAll();
                $slides = \App\Support\Legacy::mapAll($slides, 'logo');
            } catch (\Throwable) {
                $slides = [];
            }
        }

        if ($slides === []) {
            return '';
        }

        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);

        return $factory->make('home/slideshow', array_merge($context, ['slides' => $slides]))->render();
    }
}