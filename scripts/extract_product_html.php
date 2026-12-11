<?php

declare(strict_types=1);

/**
 * Trích xuất từ mirror chi tiết sản phẩm (live-mirror/pages/*_*.html.html):
 *  - intro        : bytes CHÍNH XÁC từ comment thẻ (strip-able plain, CRLF)
 *  - intro_html   : khối <ul>...</ul> trong ô info (dạng HTML khác nhau/sp product)
 *  - content      : <div class="product-content tocContent">...</div> (entity + CRLF)
 *  - accessories  : khối "Mua thêm" (attr-item) nếu có
 *
 * Usage: php scripts/extract_product_html.php [--dry] [--verbose]
 */

$root = dirname(__DIR__);
$dry = in_array('--dry', $argv, true);
$verbose = in_array('--verbose', $argv, true);

$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');

// --- schema: 2 cột mới ---
foreach (['intro_html', 'accessories'] as $col) {
    $r = $db->query("SHOW COLUMNS FROM product LIKE '" . $col . "'");
    if ($r->num_rows === 0) {
        $db->query("ALTER TABLE product ADD COLUMN `$col` TEXT NULL AFTER intro");
        echo "added column $col\n";
    }
}

// --- products + mirror index ---
$products = [];   // url => row
$r = $db->query('SELECT id_product, id_category, url, name FROM product');
while ($row = $r->fetch_assoc()) {
    $products[$row['url']] = $row;
}
$catUrl = [];
$r = $db->query('SELECT id_category, url FROM category');
while ($row = $r->fetch_assoc()) {
    $catUrl[(int) $row['id_category']] = trim($row['url'], '/');
}

$files = [];
foreach (glob($root . '/live-mirror/pages/*.html.html') ?: [] as $p) {
    $files[basename($p)] = $p;
}

/** url → mirror path (đúng {cat}_{url}.html hoặc fallback đuôi _{url}.html) */
function mirrorFor(string $url, array $catUrl, array $row, array $files): ?string
{
    $cu = $catUrl[(int) $row['id_category']] ?? '';
    if ($cu !== '' && isset($files[$cu . '_' . $url . '.html'])) {
        return $files[$cu . '_' . $url . '.html'];
    }
    foreach ($files as $bn => $p) {
        if (str_ends_with($bn, '_' . $url . '.html')) {
            return $p;
        }
    }

    return null;
}

// ============================================================ pass 1:
// intro_html + content + accessories (từ TRANG CỦA SẢN PHẨM)
$stats = ['intro_html' => 0, 'content' => 0, 'acc' => 0, 'no_mirror' => 0];

foreach ($products as $url => $row) {
    $path = mirrorFor($url, $catUrl, $row, $files);
    if ($path === null) {
        $stats['no_mirror']++;
        continue;
    }
    $b = file_get_contents($path);
    $id = (int) $row['id_product'];
    $introHtml = null;
    $content = null;
    $acc = null;

    // ---- intro_html: sau <div class="c20"></div> (sau guarantee </p>) đến trước c10 đóng info
    $g = strpos($b, 'width="40px"');
    if ($g !== false) {
        $c20 = strpos($b, '<div class="c20"></div>', $g);
        $lc = strpos($b, 'link_to_cart', $c20 !== false ? $c20 : $g);
        if ($c20 !== false && $lc !== false) {
            $start = $c20 + strlen('<div class="c20"></div>') + 1; // + \n
            // bỏ khoảng trắng đầu dòng (16 spaces)
            if (substr($b, $start, 16) === '                ') {
                $start += 16;
            }
            $endPat = "\n                <div class=\"c10\"></div>\n            </div>\n\n            <input type=\"hidden\" id=\"link_to_cart\"";
            $end = strpos($b, $endPat, $start);
            if ($end !== false) {
                $introHtml = substr($b, $start, $end - $start);
            }
        }
    }

    // ---- content: từ <div class="product-content tocContent"> đến </div> đóng (trước sharethis)
    $cs = strpos($b, '<div class="product-content tocContent">');
    $sh = strpos($b, 'sharethis-inline-share-buttons');
    if ($cs !== false && $sh !== false && $sh > $cs) {
        $t = strrpos(substr($b, 0, $sh), '</div>');       // text0h close
        $p = $t !== false ? strrpos(substr($b, 0, $t), '</div>') : false; // product-content close
        if ($p !== false) {
            $content = substr($b, $cs, $p + 6 - $cs);
        }
    }

    // ---- accessories: từ <div class="c10"></div> trước <b ...>Mua thêm</b> đến trước c20
    $mt = strpos($b, '<b class="attr_item-title">' . 'Mua thêm' . '</b>');
    if ($mt !== false) {
        $s = strrpos(substr($b, 0, $mt), '<div class="c10"></div>');
        $e = strpos($b, "\n                <div class=\"c20\"></div>", $mt);
        if ($s !== false && $e !== false && $e > $s) {
            $acc = substr($b, $s, $e - $s);
        }
    }

    if ($introHtml === null && $content === null && $acc === null) {
        continue;
    }

    if ($dry) {
        echo "DRY id=$id intro_html=" . ($introHtml !== null ? strlen($introHtml) : 'NULL')
            . ' content=' . ($content !== null ? strlen($content) : 'NULL')
            . ' acc=' . ($acc !== null ? strlen($acc) : 'NULL') . "\n";
        continue;
    }

    // không ghi đè content nếu đã có (để pass 2 xử lý riêng) — ở đây chỉ update phần tìm được
    $stmt = $db->prepare('UPDATE product SET intro_html = COALESCE(?, intro_html), content = COALESCE(?, content), accessories = COALESCE(?, accessories) WHERE id_product = ?');
    $stmt->bind_param('sssi', $introHtml, $content, $acc, $id);
    $stmt->execute();
    $stmt->close();

    if ($introHtml !== null) {
        $stats['intro_html']++;
    }
    if ($content !== null) {
        $stats['content']++;
    }
    if ($acc !== null) {
        $stats['acc']++;
    }
    if ($verbose) {
        echo "OK id=$id\n";
    }
}
echo 'pass1: ' . json_encode($stats) . ' dry=' . ($dry ? '1' : '0') . "\n";

// ============================================================ pass 2:
// intro (plain, CRLF) = strip_tags(intro_html) — đã verify 368/368 khớp DB (bản LF).
// Sản phẩm không có mirror: suy luận \n -> \r\n (trang không verify được).
$n = 0;
$miss = 0;
$r = $db->query('SELECT id_product, intro, intro_html FROM product');
$rows = [];
while ($row = $r->fetch_assoc()) {
    $rows[] = $row;
}
foreach ($rows as $row) {
    $id = (int) $row['id_product'];
    if ($row['intro_html'] !== null) {
        $intro = strip_tags($row['intro_html']);
    } else {
        $intro = str_replace("\n", "\r\n", (string) $row['intro']);
        $miss++;
    }
    if ($intro === (string) $row['intro']) {
        continue;
    }
    if ($dry) {
        echo "INTRO-Dry id=$id len=" . strlen($intro) . "\n";
        $n++;
        continue;
    }
    $stmt = $db->prepare('UPDATE product SET intro = ? WHERE id_product = ?');
    $stmt->bind_param('si', $intro, $id);
    $stmt->execute();
    $stmt->close();
    $n++;
}
echo "pass2: intro updated=$n (fallback-CRLF=$miss) dry=" . ($dry ? '1' : '0') . "\n";
