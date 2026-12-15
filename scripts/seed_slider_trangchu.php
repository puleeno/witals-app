<?php

declare(strict_types=1);
/**
 * Seed slider "trang-chu" từ data legacy còn lại:
 * - config cấp slider  ← settings.name = 'slideshow' (JSON SliderConfig)
 * - slide               ← banners (category có position LIKE '%:slideshow:%')
 *
 * Idempotent: upsert theo slug, rebuild toàn bộ slider_slides của slider đó.
 *
 * Chạy: php scripts/seed_slider_trangchu.php
 */

$db = new mysqli('127.0.0.1', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');

// ── 1. Config slider từ settings.slideshow ──────────────────────────
$row = $db->query("SELECT `value` FROM settings WHERE `name` = 'slideshow' LIMIT 1")->fetch_assoc();
$config = [];
if ($row !== null && $row['value'] !== '') {
    $decoded = json_decode((string) $row['value'], true);
    if (is_array($decoded)) {
        $config = $decoded;
    }
}
unset($config['slides']); // slide sống trong slider_slides

$defaults = [
    'id'             => 'trang-chu',
    'title'          => 'Trang chủ',
    'layout'         => 'center-stage',
    'aspectRatio'    => '16/9',
    'transition'     => 'parallax',
    'durationMs'     => 650,
    'autoplay'       => true,
    'intervalMs'     => 5500,
    'loop'           => true,
    'pauseOnHover'   => true,
    'showArrows'     => true,
    'showDots'       => true,
    'showThumbnails' => true,
    'showProgress'   => true,
];
$config = array_merge($defaults, $config);
$config['id'] = 'trang-chu';

// ── 2. Upsert slider ────────────────────────────────────────────────
$now = date('Y-m-d H:i:s');
$name = 'Trang chủ';
$slug = 'trang-chu';
$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$stmt = $db->prepare(
    'INSERT INTO sliders (name, slug, config, is_active, created_at, updated_at)
     VALUES (?, ?, ?, 1, ?, ?)
     ON DUPLICATE KEY UPDATE name = VALUES(name), config = VALUES(config),
                             is_active = 1, updated_at = VALUES(updated_at)'
);
$stmt->bind_param('sssss', $name, $slug, $json, $now, $now);
$stmt->execute();
$stmt->close();

$sliderId = (int) $db->query("SELECT id FROM sliders WHERE slug = 'trang-chu'")->fetch_assoc()['id'];

// ── 3. Slide từ banners (category slideshow) ────────────────────────
$slides = [];
$res = $db->query(
    "SELECT b.* FROM banners b
     JOIN categories c ON c.id = b.category_id
     WHERE c.position LIKE '%:slideshow:%' AND b.is_active = 1 AND b.image <> ''
     ORDER BY b.sort_order DESC, b.title ASC"
);
while ($r = $res->fetch_assoc()) {
    $slides[] = $r;
}

// Rebuild slide của slider này (idempotent)
$stmt = $db->prepare('DELETE FROM slider_slides WHERE slider_id = ?');
$stmt->bind_param('i', $sliderId);
$stmt->execute();
$stmt->close();

$insert = $db->prepare(
    'INSERT INTO slider_slides (slider_id, config, sort_order, is_active, created_at, updated_at)
     VALUES (?, ?, ?, 1, ?, ?)'
);
foreach ($slides as $b) {
    $meta = [];
    if (!empty($b['meta'])) {
        $decoded = json_decode((string) $b['meta'], true);
        if (is_array($decoded)) {
            $meta = $decoded;
        }
    }

    $slide = array_merge([
        'id'              => 'slide-' . (int) $b['id'],
        'kind'            => 'hero',
        'imageUrl'        => (string) $b['image'],
        'alt'             => (string) ($b['title'] ?? ''),
        'kicker'          => '',
        'headline'        => (string) ($b['title'] ?? ''),
        'description'     => '',
        'ctaLabel'        => '',
        'ctaHref'         => (string) ($b['link'] ?? ''),
        'align'           => 'left',
        'focalPoint'      => 'center',
        'layerAnimation'  => 'rise',
        'scrimStrength'   => 60,
    ], $meta);

    $slideJson = json_encode($slide, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sortValue = (int) $b['sort_order'];
    $insert->bind_param('isiss', $sliderId, $slideJson, $sortValue, $now, $now);
    $insert->execute();
}
$insert->close();

printf("OK: slider #%d 'trang-chu' — config %d keys, %d slide(s)\n", $sliderId, count($config), count($slides));
