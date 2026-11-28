<?php

declare(strict_types=1);

namespace Modules\BannerSlider\Controllers;

use App\Foundation\Admin\AdminController;
use App\Foundation\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Banner slider admin.
 *
 * The editor UI is the slider-builder workspace (ComposeBuilder +
 * FrontendPreview), but the data model stays the legacy `logo` table:
 *
 *   slide  (SlideItem)  →  1 row in `logo` (category = slideshow)
 *     imageUrl  → logo.image
 *     ctaHref   → logo.link
 *     headline  → logo.name
 *     position  → logo.thu_tu (10, 20, 30 …)
 *     everything else (alt, kicker, description, kind, align …) → logo.comment (JSON)
 *     logo.id_logo is carried in the posted config as `logoId` so reorder /
 *     insert / delete can be synced back safely. logo.active is never touched
 *     by the builder (use the list toggle).
 *
 *   slider-level config (layout, transition, autoplay …) → `banner_slider` row 1.
 */
class BannerSliderController extends AdminController
{
    /** banner_slider row holding the slider-level (non-slide) config. */
    private const CONFIG_ROW = 1;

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

    // =========================================================================
    // Legacy data access (logo / slideshow category)
    // =========================================================================

    private function catId(): int
    {
        try {
            $rows = $this->db()->select()->from('category')
                ->where('vitri', 'LIKE', '%:slideshow:%')
                ->where('active', 1)
                ->orderBy('thu_tu', 'ASC')
                ->limit(1)
                ->fetchAll();

            return (int) ($rows[0]['id_category'] ?? 3);
        } catch (\Throwable) {
            return 3;
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function all(): array
    {
        try {
            return $this->db()->select()->from('logo')
                ->where('id_category', $this->catId())
                ->orderBy('thu_tu', 'ASC')
                ->orderBy('id_logo', 'ASC')
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    private function find(int $id): ?array
    {
        try {
            $rows = $this->db()->select()->from('logo')
                ->where('id_logo', $id)->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function render(string $view, array $data): string
    {
        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);

        return $factory->make($view, $data)->render();
    }

    // =========================================================================
    // Slider-level config (banner_slider row 1)
    // =========================================================================

    /** @return array<string, mixed> */
    private function sliderDefaults(): array
    {
        return [
            'id'              => 'homepage-slider',
            'title'           => 'Homepage Slideshow',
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

    /** @return array<string, mixed> */
    private function storedSliderConfig(): array
    {
        try {
            $rows = $this->db()->select()->from('banner_slider')
                ->where('id', self::CONFIG_ROW)->limit(1)->fetchAll();
            $decoded = json_decode((string) ($rows[0]['config'] ?? ''), true);
            if (is_array($decoded)) {
                unset($decoded['slides']);

                return $decoded;
            }
        } catch (\Throwable) {
        }

        return [];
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

    private function saveSliderConfig(array $cfg): void
    {
        $config = $this->normalizeSliderConfig($cfg);
        unset($config['slides']);
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $db = $this->db();
        $rows = $db->select()->from('banner_slider')->where('id', self::CONFIG_ROW)->limit(1)->fetchAll();
        if ($rows === []) {
            $db->insert()->into('banner_slider')->values([
                'id'         => self::CONFIG_ROW,
                'name'       => (string) $config['title'],
                'config'     => $json,
                'active'     => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ])->run();
        } else {
            $db->update()->in('banner_slider')->where('id', self::CONFIG_ROW)->values([
                'name'       => (string) $config['title'],
                'config'     => $json,
                'updated_at' => date('Y-m-d H:i:s'),
            ])->run();
        }
    }

    // =========================================================================
    // Slide mapping (SlideItem ⇄ logo row)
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
        if (isset($s['logoId']) && (int) $s['logoId'] > 0) {
            $out['logoId'] = (int) $s['logoId'];
        }

        return $out;
    }

    /**
     * Rebuild a full SlideItem from a legacy `logo` row.
     *
     * @param  array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function slideFromRow(array $row, int $i): array
    {
        $stored = [];
        $raw = trim((string) ($row['comment'] ?? ''));
        if ($raw !== '' && str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $stored = $decoded;
            }
        }

        $name = (string) ($row['name'] ?? '');
        $base = [
            'kind'           => 'hero',
            'imageUrl'       => (string) ($row['image'] ?? ''),
            'alt'            => $name,
            'kicker'         => '',
            'headline'       => $name,
            'description'    => '',
            'ctaLabel'       => '',
            'ctaHref'        => (string) ($row['link'] ?? ''),
            'align'          => 'left',
            'focalPoint'     => 'center',
            'layerAnimation' => 'rise',
            'scrimStrength'  => 50,
        ];

        $merged = array_merge($base, $stored);

        // The mapped columns are authoritative for the legacy fields.
        $merged['imageUrl'] = (string) ($row['image'] ?? '');
        $merged['ctaHref']  = (string) ($row['link'] ?? '');
        if (trim((string) ($merged['headline'] ?? '')) === '') {
            $merged['headline'] = $name;
        }
        if (trim((string) ($merged['alt'] ?? '')) === '') {
            $merged['alt'] = $name;
        }

        $logoId = (int) ($row['id_logo'] ?? 0);
        $merged['logoId'] = $logoId;
        $merged['id']     = 'slide-' . $logoId;

        return $this->normalizeSlide($merged, $i);
    }

    /**
     * Build the config seed for the workspace, or null when there is nothing
     * to edit yet (the JS falls back to the bundled demo config).
     *
     * @return array<string, mixed>|null
     */
    private function buildSeed(): ?array
    {
        $slides = [];
        foreach ($this->all() as $i => $row) {
            $slides[] = $this->slideFromRow($row, $i + 1);
        }

        if ($slides === []) {
            return null;
        }

        $config = $this->normalizeSliderConfig($this->storedSliderConfig());
        $config['slides'] = $slides;

        return $config;
    }

    /**
     * Sync config.slides back onto the logo table: update matched rows (by
     * logoId), insert new ones, delete rows whose slide disappeared.
     *
     * @param  array<int, mixed> $slides
     */
    private function syncSlides(array $slides): void
    {
        $db  = $this->db();
        $cat = $this->catId();

        $existing = $this->all();
        $byId     = [];
        foreach ($existing as $row) {
            $byId[(int) $row['id_logo']] = $row;
        }

        // Keep the legacy thu_tu values when the slide count is unchanged
        // (they are only meaningful as an ordering); otherwise fall back to
        // 10, 20, 30 … so inserted slides slot in cleanly.
        $valid = array_values(array_filter($slides, 'is_array'));
        $legacyOrder = array_map(
            static fn (array $row): int => (int) ($row['thu_tu'] ?? 0),
            $existing
        );
        sort($legacyOrder);
        $preserveOrder = count($legacyOrder) === count($valid);

        $keep  = [];
        $index = 0;
        foreach ($valid as $slide) {
            $index++;
            $slide  = $this->normalizeSlide($slide, $index);
            $thuTu  = $preserveOrder ? (int) $legacyOrder[$index - 1] : $index * 10;
            $name   = trim($slide['headline']) !== '' ? $slide['headline'] : trim($slide['alt']);
            if ($name === '') {
                $name = 'Slide ' . $index;
            }
            $comment = json_encode($slide, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $logoId = (int) ($slide['logoId'] ?? 0);
            if ($logoId > 0 && isset($byId[$logoId])) {
                $db->update()->in('logo')->where('id_logo', $logoId)->values([
                    'name'     => $name,
                    'image'    => $slide['imageUrl'],
                    'link'     => $slide['ctaHref'],
                    'thu_tu'   => $thuTu,
                    'comment'  => $comment,
                    // logo.active is intentionally untouched.
                ])->run();
                $keep[$logoId] = true;
            } else {
                $db->insert()->into('logo')->values([
                    'id_category'  => $cat,
                    'name'         => $name,
                    'image'        => $slide['imageUrl'],
                    'link'         => $slide['ctaHref'],
                    'thu_tu'       => $thuTu,
                    'active'       => 1,
                    'ngay_dang'    => time(),
                    // NOT NULL columns without a DB default (strict mode).
                    'small_image'  => '',
                    'normal_image' => '',
                    'target'       => '',
                    'comment'      => $comment,
                ])->run();
            }
        }

        // Slides removed from the workspace → remove their rows.
        foreach ($existing as $row) {
            $logoId = (int) $row['id_logo'];
            if (!isset($keep[$logoId])) {
                $db->delete()->from('logo')->where('id_logo', $logoId)->run();
            }
        }
    }

    // =========================================================================
    // Pages
    // =========================================================================

    public function index(Request $request): Response
    {
        $content = $this->render('banner-slider/list', ['rows' => $this->all()]);

        return Response::html($this->adminPage('Banner Slider', $content, [
            'new_url'   => '/dashboard/banner-slider/create',
            'new_label' => 'Thêm slide',
        ]));
    }

    public function create(Request $request): Response
    {
        $seed = $this->buildSeed();
        $content = $this->render('banner-slider/edit', [
            'id'    => 0,
            'isNew' => true,
            'seed'  => $seed === null ? null : $this->encodeSeed($seed),
        ]);

        return Response::html($this->adminPage('Thêm slide', $content, $this->builderAssets() + [
            'breadcrumbs' => ['Banner Slider' => '/dashboard/banner-slider', 'Tạo mới' => ''],
        ]));
    }

    public function edit(Request $request, string $id): Response
    {
        $row = $this->find((int) $id);
        if ($row === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Slide không tồn tại.</p>'), 404);
        }

        $seed = $this->buildSeed();
        $content = $this->render('banner-slider/edit', [
            'id'    => (int) $row['id_logo'],
            'isNew' => false,
            'seed'  => $seed === null ? null : $this->encodeSeed($seed),
        ]);

        return Response::html($this->adminPage('Sửa slider', $content, $this->builderAssets() + [
            'breadcrumbs' => ['Banner Slider' => '/dashboard/banner-slider', (string) ($row['name'] ?? '') => ''],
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
        return $this->save($request);
    }

    public function update(Request $request, string $id): Response
    {
        return $this->save($request);
    }

    private function save(Request $request): Response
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
                ['breadcrumbs' => ['Banner Slider' => '/dashboard/banner-slider', 'Lỗi' => '']]
            ), 400);
        }

        try {
            $this->saveSliderConfig($config);
            $this->syncSlides($config['slides']);
        } catch (\Throwable $e) {
            return Response::html($this->adminPage('Lỗi', '<p>Không lưu được: ' . htmlspecialchars($e->getMessage()) . '</p>'), 500);
        }

        return Response::redirect('/dashboard/banner-slider');
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $this->db()->delete()->from('logo')->where('id_logo', (int) $id)->run();
        } catch (\Throwable) {
        }

        return Response::redirect('/dashboard/banner-slider');
    }

    public function toggle(Request $request, string $id): Response
    {
        $row = $this->find((int) $id);
        if ($row !== null) {
            try {
                $this->db()->update()->in('logo')->where('id_logo', (int) $id)
                    ->values(['active' => (int) ($row['active'] ?? 1) === 1 ? 0 : 1])->run();
            } catch (\Throwable) {
            }
        }

        return Response::redirect('/dashboard/banner-slider');
    }
}
