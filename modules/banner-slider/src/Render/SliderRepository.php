<?php

declare(strict_types=1);

namespace Modules\BannerSlider\Render;

use Cycle\Database\DatabaseInterface;

/**
 * Đọc slider từ 2 bảng mới `sliders` + `slider_slides`.
 *
 * Config của slider = JSON SliderConfig (không có key `slides`);
 * slide riêng trong `slider_slides.config` = JSON SlideItem.
 */
final class SliderRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return array{config: array<string, mixed>, slides: array<int, array<string, mixed>>}|null
     */
    public function findBySlug(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }

        try {
            $rows = $this->db->select()->from('sliders')
                ->where('slug', $slug)
                ->where('is_active', 1)
                ->limit(1)
                ->fetchAll();
        } catch (\Throwable) {
            return null;
        }

        $row = $rows[0] ?? null;
        if ($row === null) {
            return null;
        }

        $config = json_decode((string) ($row['config'] ?? ''), true);
        $config = is_array($config) ? $config : [];

        try {
            $slideRows = $this->db->select()->from('slider_slides')
                ->where('slider_id', (int) $row['id'])
                ->where('is_active', 1)
                ->orderBy('sort_order', 'DESC')
                ->fetchAll();
        } catch (\Throwable) {
            $slideRows = [];
        }

        $slides = [];
        foreach ($slideRows as $slideRow) {
            $slide = json_decode((string) ($slideRow['config'] ?? ''), true);
            if (is_array($slide) && $slide !== []) {
                $slides[] = $slide;
            }
        }

        return ['config' => $config, 'slides' => $slides];
    }
}
