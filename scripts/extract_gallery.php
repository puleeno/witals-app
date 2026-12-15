<?php

declare(strict_types=1);

/**
 * Gallery extraction: lấy src TOP từ mirror chi tiết sản phẩm
 * (live-mirror/pages/{cat}_{url}.html.html) → ghi đè sys_image.
 *
 * Slide = sys_image rows, ORDER BY thu_tu (old-source db_sys_image::getList).
 * Lưu EXACT top src từ mirror (không reverse-derive).
 *
 * Usage: php scripts/extract_gallery.php [--dry] [--verbose]
 */

$root = dirname(__DIR__);
$dry = in_array('--dry', $argv, true);
$verbose = in_array('--verbose', $argv, true);

$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');

$mirrorDir = $root . '/live-mirror/pages';

// --- Load products + categories ---
$products = [];
$res = $db->query('SELECT id_product, id_category, url, name FROM product');
while ($row = $res->fetch_assoc()) {
    $products[] = $row;
}
$catUrl = [];
$res = $db->query('SELECT id_category, url FROM category');
while ($row = $res->fetch_assoc()) {
    $catUrl[(int) $row['id_category']] = trim($row['url'], '/');
}

// index mirror files: basename → path
$files = [];
foreach (glob($mirrorDir . '/*.html.html') ?: [] as $p) {
    $files[basename($p)] = $p;
}

$updated = 0;
$noMirror = 0;
$noGallery = 0;

foreach ($products as $p) {
    $id = (int) $p['id_product'];
    $url = $p['url'];                    // e.g. cay-bang-singapore-gia-160cm.html
    $cu = $catUrl[(int) $p['id_category']] ?? '';

    // expected: {cat}_{url}.html
    $candidates = [];
    if ($cu !== '') {
        $candidates[] = $cu . '_' . $url . '.html';
    }
    // fallback: any mirror ending _{url}.html
    $found = isset($files[$candidates[0] ?? '']);
    if (!$found) {
        foreach ($files as $bn => $_) {
            if (str_ends_with($bn, '_' . $url . '.html')) {
                $candidates[] = $bn;
                break;
            }
        }
    }

    $mirrorPath = null;
    foreach ($candidates as $bn) {
        if (isset($files[$bn])) {
            $mirrorPath = $files[$bn];
            break;
        }
    }

    if ($mirrorPath === null) {
        $noMirror++;
        continue;
    }

    $bytes = file_get_contents($mirrorPath);
    $gi = strpos($bytes, 'swiper-container gallery-top"');
    $ti = strpos($bytes, 'swiper-container gallery-thumbs-pro"');
    if ($gi === false || $ti === false || $ti <= $gi) {
        $noGallery++;
        if ($verbose) {
            echo "NO-GALLERY id=$id url=$url\n";
        }
        continue;
    }

    $region = substr($bytes, $gi, $ti - $gi);
    if (!preg_match_all('/src="([^"]+)"/', $region, $m) || count($m[1]) === 0) {
        $noGallery++;
        continue;
    }
    $srcs = $m[1];

    $slides = substr_count($region, 'swiper-slide');
    if ($slides !== count($srcs)) {
        echo "WARN mismatch id=$id slides=$slides imgs=" . count($srcs) . " file=$mirrorPath\n";
    }

    if ($dry) {
        echo "DRY id=$id slides=" . count($srcs) . " first={$srcs[0]}\n";
        $updated++;
        continue;
    }

    $db->begin_transaction();
    try {
        $stmt = $db->prepare('DELETE FROM sys_image WHERE table_name=? AND id_item=? AND id_value=?');
        $stmt->bind_param('ssi', $tn, $ii, $id);
        $tn = 'product';
        $ii = 'id_product';
        $stmt->execute();
        $stmt->close();

        $ins = $db->prepare('INSERT INTO sys_image (name, image_desc, thu_tu, image, id_category, table_name, id_item, id_value, type_code, active) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, 1)');
        $name = $p['name'];
        $desc = '';
        foreach ($srcs as $i => $src) {
            $tn2 = 'product';
            $ii2 = 'id_product';
            $tc = '';
            $ins->bind_param('ssissssi', $name, $desc, $i, $src, $tn2, $ii2, $id, $tc);
            $ins->execute();
        }
        $ins->close();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        echo "ERR id=$id: {$e->getMessage()}\n";
        continue;
    }

    $updated++;
    if ($verbose) {
        echo "OK id=$id slides=" . count($srcs) . "\n";
    }
}

echo "updated=$updated noMirror=$noMirror noGallery=$noGallery dry=" . ($dry ? '1' : '0') . "\n";
