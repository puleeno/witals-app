<?php

declare(strict_types=1);

namespace Modules\BannerSlider\Controllers;

use App\Foundation\Admin\AdminController;
use App\Foundation\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Slider builder admin — multi-slider trên bảng mới.
 *
 * Data model:
 *
 *   slider  →  1 row trong `sliders`
 *     name / slug            → sliders.name / sliders.slug
 *     layout, transition …   → sliders.config (JSON SliderConfig, không có slides)
 *     is_active              → toggle từ list
 *
 *   slide   →  1 row trong `slider_slides`
 *     SlideItem JSON đầy đủ → slider_slides.config
 *     thứ tự hiển thị        → slider_slides.sort_order (ASC: 10, 20, 30 …)
 *
 * Builder UI (ComposeBuilder + FrontendPreview) giữ nguyên contract:
 * seed = SliderConfig + slides qua <script id="bsSeed">, submit = JSON trong
 * input[name=config] (#bsConfig) → controller parse và ghi xuống 2 bảng.
 * Token nhúng frontend: [slider:slug].
 */
class BannerSliderController extends AdminController
{
    private const KINDS = ['hero', 'split', 'promo', 'video', 'testimonial', 'image-only'];
    private const ALIGNMENTS = ['left', 'center', 'right'];
    private const FOCALS = ['center', 'top', 'bottom', 'left', 'right'];
    private const ANIMATIONS = ['rise', 'slide-left', 'wipe', 'none'];
    private const LAYOUTS = [
        'hero', 'carousel', 'cards-2', 'cards-3', 'center-stage',
        'bento-split', 'vertical', 'stacked-deck', 'magazine-grid', 'tab-bar',
    ];
    private const ASPECTS = ['16/9', '21/9', '16/10', '4/3'];
    private const TRANSITIONS = [
        'slide', 'fade', 'scale', 'mask', 'flow', 'kenburns', 'parallax', 'disintegrate',
    ];
    private const BOOL_KEYS = [
        'autoplay', 'loop', 'pauseOnHover', 'showArrows', 'showDots', 'showThumbnails', 'showProgress',
    ];
    private const OPTIONAL_SLIDE_KEYS = ['mediaUrl', 'secondaryMeta', 'authorName', 'secondaryCtaLabel'];

    public function __construct(Application $app)
    {
        parent::__construct($app);
    }

    // =========================================================================
    // Assets
    // =========================================================================

    /** Per-page assets for the workspace (must be passed to adminPage()). */
    private function builderAssets(): array
    {
        return [
            'css' => ['banner-slider-builder' => '/css/banner-slider-builder.css'],
            'js'  => ['banner-slider-builder' => '/js/banner-slider-builder.js'],
        ];
    }

    private function render(string $view, array $data): string
    {
        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);

        return $factory->make($view, $data)->render();
    }

    // =========================================================================
    // sliders / slider_slides access
    // =========================================================================

    /** @return array<int, array<string, mixed>> */
    private function allSliders(): array
    {
        try {
            $rows = $this->db()->select()->from('sliders')->orderBy('id', 'ASC')->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $counts = [];
        try {
            foreach ($this->db()->select()->from('slider_slides')->fetchAll() as $slide) {
                $sid = (int) ($slide['slider_id'] ?? 0);
                $counts[$sid] = ($counts[$sid] ?? 0) + 1;
            }
        } catch (\Throwable) {
        }

        foreach ($rows as $i => $row) {
            $rows[$i]['slide_count'] = $counts[(int) $row['id']] ?? 0;
        }

        return $rows;
    }

    private function findSlider(int $id): ?array
    {
        try {
            $rows = $this->db()->select()->from('sliders')->where('id', $id)->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<int, array<string, mixed>> SlideItem đã decode, thứ tự ASC */
    private function slidesOf(int $sliderId): array
    {
        try {
            $rows = $this->db()->select()->from('slider_slides')
                ->where('slider_id', $sliderId)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string) ($row['config'] ?? ''), true);
            if (is_array($decoded) && $decoded !== []) {
                $decoded['_rowId'] = (int) $row['id'];
                $decoded['_active'] = (int) ($row['is_active'] ?? 1);
                $out[] = $decoded;
            }
        }

        return $out;
    }

    private function slugTaken(string $slug, int $exceptId): bool
    {
        try {
            $rows = $this->db()->select()->from('sliders')->where('slug', $slug)->limit(5)->fetchAll();
            foreach ($rows as $row) {
                if ((int) $row['id'] !== $exceptId) {
                    return true;
                }
            }
        } catch (\Throwable) {
        }

        return false;
    }

    private function slugify(string $text): string
    {
        $text = trim($text);
        if ($text !== '' && function_exists('iconv')) {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//', $text);
            if (is_string($ascii) && trim($ascii, '? ') !== '') {
                $text = $ascii;
            }
        }
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return $text !== '' ? $text : 'slider-' . date('YmdHis');
    }

    // =========================================================================
    // Slider-level config (sliders.config)
    // =========================================================================

    /** @return array<string, mixed> */
    private function sliderDefaults(): array
    {
        return [
            'id'              => 'slider',
            'title'           => 'Slider',
            'layout'          => 'hero',
            'aspectRatio'     => '16/9',
            'transition'      => 'parallax',
            'durationMs'      => 650,
            'autoplay'        => true,
            'intervalMs'      => 5500,
            'loop'            => true,
            'pauseOnHover'    => true,
            'showArrows'      => true,
            'showDots'        => true,
            'showThumbnails'  => true,
            'showProgress'    => true,
        ];
    }

    /**
     * Merge arbitrary (posted / stored) slider-level values over the defaults,
     * keeping only known keys with sane types.
     *
     * @param  array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function normalizeSliderConfig(array $cfg): array
    {
        $out = $this->sliderDefaults();

        foreach (['id', 'title'] as $key) {
            if (isset($cfg[$key]) && is_string($cfg[$key]) && trim($cfg[$key]) !== '') {
                $out[$key] = trim($cfg[$key]);
            }
        }
        if (isset($cfg['layout']) && in_array($cfg['layout'], self::LAYOUTS, true)) {
            $out['layout'] = $cfg['layout'];
        }
        if (isset($cfg['aspectRatio']) && in_array($cfg['aspectRatio'], self::ASPECTS, true)) {
            $out['aspectRatio'] = $cfg['aspectRatio'];
        }
        if (isset($cfg['transition']) && in_array($cfg['transition'], self::TRANSITIONS, true)) {
            $out['transition'] = $cfg['transition'];
        }
        foreach (['durationMs', 'intervalMs'] as $key) {
            if (isset($cfg[$key]) && is_numeric($cfg[$key]) && (int) $cfg[$key] > 0) {
                $out[$key] = (int) $cfg[$key];
            }
        }
        foreach (self::BOOL_KEYS as $key) {
            if (isset($cfg[$key]) && is_bool($cfg[$key])) {
                $out[$key] = $cfg[$key];
            }
        }

        return $out;
    }

    // =========================================================================
    // Slide normalization (SlideItem)
    // =========================================================================

    /**
     * Force a slide into the exact shape FrontendPreview / ComposeBuilder
     * expect (every non-optional key present, correct enum values).
     *
     * @param  array<string, mixed> $s
     * @return array<string, mixed>
     */
    private function normalizeSlide(array $s, int $i): array
    {
        $str = static function (array $src, string $key): string {
            return isset($src[$key]) && is_string($src[$key]) ? $src[$key] : '';
        };

        $out = [
            'id'              => $str($s, 'id') !== '' ? $str($s, 'id') : 'slide-' . $i,
            'kind'            => in_array($s['kind'] ?? null, self::KINDS, true) ? $s['kind'] : 'hero',
            'imageUrl'        => $str($s, 'imageUrl'),
            'alt'             => $str($s, 'alt'),
            'kicker'          => $str($s, 'kicker'),
            'headline'        => $str($s, 'headline'),
            'description'     => $str($s, 'description'),
            'ctaLabel'        => $str($s, 'ctaLabel'),
            'ctaHref'         => $str($s, 'ctaHref'),
            'align'           => in_array($s['align'] ?? null, self::ALIGNMENTS, true) ? $s['align'] : 'left',
            'focalPoint'      => in_array($s['focalPoint'] ?? null, self::FOCALS, true) ? $s['focalPoint'] : 'center',
            'layerAnimation'  => in_array($s['layerAnimation'] ?? null, self::ANIMATIONS, true) ? $s['layerAnimation'] : 'rise',
            'scrimStrength'   => max(0, min(100, (int) ($s['scrimStrength'] ?? 50))),
        ];

        foreach (self::OPTIONAL_SLIDE_KEYS as $key) {
            if (isset($s[$key]) && is_string($s[$key]) && $s[$key] !== '') {
                $out[$key] = $s[$key];
            }
        }

        return $out;
    }

    /**
     * Build the config seed for the workspace: SliderConfig + slides của
     * đúng slider đó. Slide rỗng → seed vẫn trả về (canvas trống, không
     * fallback demo config).
     *
     * @return array<string, mixed>|null null khi không tìm thấy slider
     */
    private function buildSeed(int $sliderId): ?array
    {
        $row = $this->findSlider($sliderId);
        if ($row === null) {
            return null;
        }

        $stored = json_decode((string) ($row['config'] ?? ''), true);
        $config = $this->normalizeSliderConfig(is_array($stored) ? $stored : []);

        $slides = [];
        foreach ($this->slidesOf($sliderId) as $i => $slide) {
            unset($slide['_rowId'], $slide['_active']);
            $slides[] = $this->normalizeSlide($slide, $i + 1);
        }
        $config['slides'] = $slides;

        return $config;
    }

    /**
     * Rebuild slider_slides của một slider theo posted slides:
     * - slide có `id` trùng slide đang lưu → update config + sort_order,
     *   giữ nguyên is_active (builder không bật/tắt per-slide);
     * - slide mới → insert (is_active = 1);
     * - slide biến mất → delete row.
     *
     * @param array<int, mixed> $slides
     */
    private function syncSlides(int $sliderId, array $slides): void
    {
        $db = $this->db();

        $existing = [];
        try {
            $rows = $db->select()->from('slider_slides')->where('slider_id', $sliderId)->fetchAll();
            foreach ($rows as $row) {
                $decoded = json_decode((string) ($row['config'] ?? ''), true);
                $sid = is_array($decoded) ? (string) ($decoded['id'] ?? '') : '';
                if ($sid !== '') {
                    $existing[$sid] = (int) $row['id'];
                }
            }
        } catch (\Throwable) {
        }

        $now = date('Y-m-d H:i:s');
        $keep = [];
        $index = 0;

        foreach ($slides as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $index++;
            $slide = $this->normalizeSlide($raw, $index);
            $json = json_encode($slide, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $sort = $index * 10;
            $sid = (string) $slide['id'];

            if (isset($existing[$sid])) {
                $db->update()->in('slider_slides')->where('id', $existing[$sid])->values([
                    'config'     => $json,
                    'sort_order' => $sort,
                    'updated_at' => $now,
                ])->run();
                $keep[$existing[$sid]] = true;
            } else {
                $db->insert()->into('slider_slides')->values([
                    'slider_id'  => $sliderId,
                    'config'     => $json,
                    'sort_order' => $sort,
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->run();
            }
        }

        // Slide xoá trong builder → xoá row.
        foreach ($existing as $rowId) {
            if (!isset($keep[$rowId])) {
                $db->delete()->from('slider_slides')->where('id', $rowId)->run();
            }
        }
    }

    // =========================================================================
    // Pages
    // =========================================================================

    public function index(Request $request): Response
    {
        $content = $this->render('banner-slider/list', ['rows' => $this->allSliders()]);

        return Response::html($this->adminPage('Slider builder', $content, [
            'new_url'   => '/dashboard/banner-slider/create',
            'new_label' => 'Thêm slider',
        ]));
    }

    public function create(Request $request): Response
    {
        $content = $this->render('banner-slider/edit', [
            'id'    => 0,
            'isNew' => true,
            'name'  => '',
            'slug'  => '',
            'seed'  => null, // builder fallback → demo config
        ]);

        return Response::html($this->adminPage('Thêm slider', $content, $this->builderAssets() + [
            'breadcrumbs' => ['Slider builder' => '/dashboard/banner-slider', 'Tạo mới' => ''],
        ]));
    }

    public function edit(Request $request, string $id): Response
    {
        $row = $this->findSlider((int) $id);
        if ($row === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Slider không tồn tại.</p>'), 404);
        }

        $seed = $this->buildSeed((int) $row['id']);
        $content = $this->render('banner-slider/edit', [
            'id'    => (int) $row['id'],
            'isNew' => false,
            'name'  => (string) $row['name'],
            'slug'  => (string) $row['slug'],
            'seed'  => $seed === null ? null : $this->encodeSeed($seed),
        ]);

        return Response::html($this->adminPage('Sửa slider', $content, $this->builderAssets() + [
            'breadcrumbs' => ['Slider builder' => '/dashboard/banner-slider', (string) ($row['name'] ?? '') => ''],
        ]));
    }

    /** JSON for the inline <script type="application/json" id="bsSeed"> tag. */
    private function encodeSeed(array $seed): string
    {
        return json_encode(
            $seed,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );
    }

    // =========================================================================
    // Writes
    // =========================================================================

    public function store(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function update(Request $request, string $id): Response
    {
        return $this->save($request, (int) $id);
    }

    private function save(Request $request, ?int $sliderId): Response
    {
        $raw    = (string) ($request->input('config') ?? '');
        $config = json_decode($raw, true);

        if (!is_array($config) || !isset($config['slides']) || !is_array($config['slides'])) {
            // The builder never ran (JS disabled / asset missing): refuse to
            // write instead of wiping the slider.
            return Response::html($this->adminPage(
                'Lỗi',
                '<p>Không nhận được cấu hình từ builder. Hãy kiểm tra trình duyệt (JavaScript) rồi thử lại.</p>'
                . '<p><a class="admin-btn" href="/dashboard/banner-slider">Quay lại</a></p>',
                ['breadcrumbs' => ['Slider builder' => '/dashboard/banner-slider', 'Lỗi' => '']]
            ), 400);
        }

        $name = trim((string) ($request->input('name') ?? ''));
        $slug = trim((string) ($request->input('slug') ?? ''));
        if ($name === '') {
            $name = $sliderId !== null ? (string) ($this->findSlider($sliderId)['name'] ?? 'Slider') : 'Slider';
        }
        $slug = $this->slugify($slug !== '' ? $slug : $name);

        if ($this->slugTaken($slug, $sliderId ?? 0)) {
            return Response::html($this->adminPage(
                'Lỗi',
                '<p>Slug <code>' . htmlspecialchars($slug, ENT_QUOTES) . '</code> đã tồn tại. Chọn slug khác.</p>'
                . '<p><a class="admin-btn" href="/dashboard/banner-slider">Quay lại</a></p>',
                ['breadcrumbs' => ['Slider builder' => '/dashboard/banner-slider', 'Lỗi' => '']]
            ), 400);
        }

        $sliderConfig = $this->normalizeSliderConfig($config);
        unset($sliderConfig['slides']);
        $json = json_encode($sliderConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now  = date('Y-m-d H:i:s');

        try {
            $db = $this->db();
            if ($sliderId === null) {
                $db->insert()->into('sliders')->values([
                    'name'       => $name,
                    'slug'       => $slug,
                    'config'     => $json,
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->run();

                $rows = $db->select()->from('sliders')->where('slug', $slug)->limit(1)->fetchAll();
                $sliderId = (int) ($rows[0]['id'] ?? 0);
                if ($sliderId === 0) {
                    throw new \RuntimeException('Không tạo được slider.');
                }
            } else {
                $db->update()->in('sliders')->where('id', $sliderId)->values([
                    'name'       => $name,
                    'slug'       => $slug,
                    'config'     => $json,
                    'updated_at' => $now,
                ])->run();
            }

            $this->syncSlides($sliderId, $config['slides']);
        } catch (\Throwable $e) {
            return Response::html($this->adminPage('Lỗi', '<p>Không lưu được: ' . htmlspecialchars($e->getMessage()) . '</p>'), 500);
        }

        return Response::redirect('/dashboard/banner-slider');
    }

    public function destroy(Request $request, string $id): Response
    {
        $sliderId = (int) $id;
        try {
            $db = $this->db();
            $db->delete()->from('slider_slides')->where('slider_id', $sliderId)->run();
            $db->delete()->from('sliders')->where('id', $sliderId)->run();
        } catch (\Throwable) {
        }

        return Response::redirect('/dashboard/banner-slider');
    }

    public function toggle(Request $request, string $id): Response
    {
        $row = $this->findSlider((int) $id);
        if ($row !== null) {
            try {
                $this->db()->update()->in('sliders')->where('id', (int) $id)
                    ->values([
                        'is_active'  => (int) ($row['is_active'] ?? 1) === 1 ? 0 : 1,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ])->run();
            } catch (\Throwable) {
            }
        }

        return Response::redirect('/dashboard/banner-slider');
    }
}
