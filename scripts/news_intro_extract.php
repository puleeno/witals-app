<?php
/**
 * Trích xuất lại intro (rich, từ mirror chi tiết) + intro_list (text, từ mirror
 * listing) ở chế độ BINARY (giữ \r\n) và so với DB.
 *
 * Usage: php scripts/news_intro_extract.php [--sql]
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$sp32 = str_repeat(' ', 32);
$sp36 = str_repeat(' ', 36);
$LEAD = "\n" . $sp36;

$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');

// ---------------------------------------------------------------- 1. list IL
$PREFIX = '<div class="newscat-intro text-line-4 m-text-line-3">';
$targets = [
    ['tin-tuc', 9],
    ['goc-trang-tri', 2],
    ['goc-tu-van', 3],
    ['meo-hay', 1],
    ['tin-san-pham', 2],
];

$il = [];      // url => intro_list
$name = [];    // url => name (từ list)
$img = [];     // url => src ảnh (để so image)
$hrefSeen = [];

foreach ($targets as [$slug, $pages]) {
    for ($p = 1; $p <= $pages; $p++) {
        $f = $root . '/live-mirror/pages/' . ($p === 1 ? $slug : $slug . '-page-' . $p) . '.html';
        if (!is_file($f)) {
            echo "MISSING $f\n";
            continue;
        }
        $s = file_get_contents($f);
        $i = strpos($s, '<div class="newslist">');
        $j = strpos($s, '<div class="flex_center">', $i);
        if ($i === false || $j === false) {
            echo "NO REGION $f\n";
            continue;
        }
        $seg = substr($s, $i, $j - $i);
        foreach (explode('<div class="flex-container">', $seg) as $n => $piece) {
            if ($n === 0 || !str_contains($piece, $PREFIX)) {
                continue;
            }
            if (!preg_match('/<a href="([^"]+)" class="newsimg">/', $piece, $m)) {
                echo "NO HREF in " . basename($f) . "\n";
                continue;
            }
            $href = $m[1];
            $url = substr($href, (int) strrpos($href, '/') + 1);
            $hrefSeen[$url] = true;

            $a0 = strpos($piece, $PREFIX);
            $a0 += strlen($PREFIX);
            if (substr($piece, $a0, strlen($LEAD)) !== $LEAD) {
                echo "BAD LEAD for $url\n";
                continue;
            }
            $a0 += strlen($LEAD);

            // tail: \r\n| \n + 32 spaces ngay trước </div>
            $tCrlf = strpos($piece, "\r\n" . $sp32, $a0);
            $tLf = strpos($piece, "\n" . $sp32, $a0);
            if ($tCrlf === false && $tLf === false) {
                echo "NO TAIL for $url\n";
                continue;
            }
            $t = $tCrlf === false ? $tLf : ($tLf === false ? $tCrlf : min($tCrlf, $tLf));
            $il[$url] = substr($piece, $a0, $t - $a0);

            // name
            if (preg_match('/<h3  class="newsname text-line-3 m-text-line-2">\s*<a href="[^"]*">\n\s*(.*?)\n\s*<\/a>/s', $piece, $nm)) {
                $name[$url] = $nm[1];
            }
            // image src
            if (preg_match('/<img  src="([^"]*)" alt/', $piece, $im)) {
                $img[$url] = $im[1];
            } else {
                $img[$url] = '';
            }
        }
    }
}
echo 'list items: ' . count($il) . "\n";

// ------------------------------------------------- 2. detail rich intro
$rich = [];
$files = glob($root . '/live-mirror/pages/*.html');
$mapFile = 0;
foreach ($files as $f) {
    $base = basename($f);
    if (!str_contains($base, '_')) {
        continue;
    }
    $stem = preg_replace('/\.html$/', '', $base);   // strip MỘT .html
    $us = strpos($stem, '_');
    if ($us === false) {
        continue;
    }
    $url = substr($stem, $us + 1);
    if (!isset($il[$url])) {
        continue;
    }
    $s = file_get_contents($f);
    $a = strpos($s, '<div class="newsdetail-intro">');
    if ($a === false) {
        continue;
    }
    $a += strlen('<div class="newsdetail-intro">');
    // track nesting div
    $depth = 0;
    $len = strlen($s);
    $end = null;
    for ($k = $a; $k < $len; ) {
        $nd = strpos($s, '<div', $k);
        $nc = strpos($s, '</div>', $k);
        if ($nc === false) {
            break;
        }
        if ($nd !== false && $nd < $nc) {
            $depth++;
            $k = $nd + 4;
            continue;
        }
        if ($depth === 0) {
            $end = $nc;
            break;
        }
        $depth--;
        $k = $nc + 6;
    }
    if ($end === null) {
        echo "NO END for $url ($base)\n";
        continue;
    }
    $rich[$url] = substr($s, $a, $end - $a);
    $mapFile++;
}
// alias: id146 đổi url thành 'cay-gia-hcm' nhưng mirror dùng url cũ.
$alias = ['cay-gia-hcm' => 'top-7-dia-chi-phan-phoi-cay-gia-gia-re-tphcm'];
foreach ($alias as $url => $old) {
    if (isset($rich[$url])) {
        continue;
    }
    foreach (glob($root . '/live-mirror/pages/*_' . $old . '.html*') as $f) {
        $s = file_get_contents($f);
        $a = strpos($s, '<div class="newsdetail-intro">');
        if ($a === false) {
            continue;
        }
        $a += strlen('<div class="newsdetail-intro">');
        $depth = 0;
        $end = null;
        $len = strlen($s);
        for ($k = $a; $k < $len; ) {
            $nd = strpos($s, '<div', $k);
            $nc = strpos($s, '</div>', $k);
            if ($nc === false) {
                break;
            }
            if ($nd !== false && $nd < $nc) {
                $depth++;
                $k = $nd + 4;
                continue;
            }
            if ($depth === 0) {
                $end = $nc;
                break;
            }
            $depth--;
            $k = $nc + 6;
        }
        if ($end !== null) {
            $rich[$url] = substr($s, $a, $end - $a);
            echo "rich alias $url <= " . basename($f) . "\n";
        }
    }
}
echo 'detail intros: ' . count($rich) . " (files mapped $mapFile)\n";

// ------------------------------------------------------------- 3. compare
$ok = 0;
$badName = [];
$badIntro = [];
$missingRich = [];
$sp24 = str_repeat(' ', 24);
$sp20 = str_repeat(' ', 20);
foreach ($il as $url => $v) {
    if (!isset($rich[$url])) {
        $missingRich[] = $url;
        continue;
    }
    // Quan hệ đã verify: strip_tags(rich) = "\n" + 24sp + IL + "\n" + 20sp
    $expect = "\n" . $sp24 . $v . "\n" . $sp20;
    if (strip_tags($rich[$url]) === $expect) {
        $ok++;
    } else {
        $badIntro[] = $url;
    }
}
echo "strip_tags(rich)==intro_list : $ok / " . count($il) . "\n";
if ($missingRich) {
    echo 'missing rich (' . count($missingRich) . '): ' . implode(', ', array_slice($missingRich, 0, 10)) . "\n";
}
if ($badIntro) {
    echo 'bad intro (' . count($badIntro) . '): ' . implode(', ', array_slice($badIntro, 0, 10)) . "\n";
}

// name vs DB
$res = $db->query('SELECT url, name, image FROM news WHERE active=1');
$dbName = [];
$dbImg = [];
while ($r = $res->fetch_assoc()) {
    $dbName[$r['url']] = $r['name'];
    $dbImg[$r['url']] = $r['image'];
}
foreach ($name as $url => $n) {
    if (!isset($dbName[$url])) {
        echo "NO DB name row: $url\n";
        continue;
    }
    if ($dbName[$url] !== $n) {
        $badName[$url] = [$dbName[$url], $n];
    }
}
echo 'name mismatches: ' . count($badName) . "\n";
foreach ($badName as $u => [$a, $b]) {
    echo "  $u\n    db  = " . var_export($a, true) . "\n    live= " . var_export($b, true) . "\n";
}

// image vs DB (so thumb)
$badImg = 0;
foreach ($img as $url => $src) {
    if (!isset($dbImg[$url])) {
        continue;
    }
    $dbi = $dbImg[$url];
    if ($dbi === '') {
        if ($src !== '') {
            $badImg++;
            echo "  IMG db empty but live=$src ($url)\n";
        }
        continue;
    }
    // so sanh thumb
    $p = str_replace('//', '/', rawurldecode($dbi));
    $pos = strrpos($p, '/');
    $dir = $pos === false ? '' : substr($p, 0, $pos);
    $base = $pos === false ? $p : substr($p, $pos + 1);
    $dot = strrpos($base, '.');
    $ext = $dot === false ? '' : substr($base, $dot + 1);
    $stem = $dot === false ? $base : substr($base, 0, $dot);
    $thumb = '/temp/' . str_replace('/', '-', $dir) . '_' . $stem . '_cr_360x240.' . $ext;
    if ($thumb !== $src) {
        $badImg++;
        if ($badImg <= 6) {
            echo "  IMG $url\n    db  -> $thumb\n    live= $src\n";
        }
    }
}
echo "image mismatches: $badImg\n";

// ------------------------------------------------------------------ 4. SQL
if (in_array('--sql', $argv, true)) {
    $out = "-- news intro/intro_list re-extract (binary, CRLF preserved)\n";
    foreach ($il as $url => $v) {
        $out .= "UPDATE news SET intro_list='" . $db->real_escape_string($v) . "' WHERE url='" . $db->real_escape_string($url) . "';\n";
    }
    foreach ($rich as $url => $v) {
        $out .= "UPDATE news SET intro='" . $db->real_escape_string($v) . "' WHERE url='" . $db->real_escape_string($url) . "';\n";
    }
    foreach ($badName as $url => [, $n]) {
        $out .= "UPDATE news SET name='" . $db->real_escape_string($n) . "' WHERE url='" . $db->real_escape_string($url) . "';\n";
    }
    file_put_contents('/tmp/news_intro_bin.sql', $out);
    echo "wrote /tmp/news_intro_bin.sql (" . substr_count($out, "\n") . " lines)\n";
}
