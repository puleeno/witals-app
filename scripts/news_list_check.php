<?php
/**
 * Kiểm tra NewsLister::itemsHtml() byte-exact với live-mirror.
 * Usage: php scripts/news_list_check.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);

spl_autoload_register(static function (string $class) use ($root): void {
    $ns = 'Modules\\Pages\\';
    if (str_starts_with($class, $ns)) {
        $file = $root . '/modules/pages/src/' . str_replace('\\', '/', substr($class, strlen($ns))) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

use Modules\Pages\Support\NewsLister;

$mysqli = new mysqli('localhost', 'root', 'root', 'xanhvina');
$mysqli->set_charset('utf8mb4');

$sp24 = str_repeat(' ', 24);

/** @return array<int, array<string, mixed>> */
function newsRows(mysqli $db, int $idc): array
{
    $ids = (string) $idc; // các cat news không có con
    $sql = "SELECT * FROM news WHERE active=1 AND (id_category IN ($ids)"
        . " OR groupcat LIKE '%:" . $idc . ":%') ORDER BY thu_tu DESC, name ASC";
    $res = $db->query($sql);
    $out = [];
    while ($r = $res->fetch_assoc()) {
        $out[] = $r;
    }

    return $out;
}

function liveItems(string $file, string $sp24): ?string
{
    $s = file_get_contents($file);
    if ($s === false) {
        return null;
    }
    $i = strpos($s, '<div class="newslist">');
    $j = strpos($s, '<div class="flex_center">', $i === false ? 0 : $i);
    if ($i === false || $j === false) {
        return null;
    }
    $seg = substr($s, $i, $j - $i);
    $start = strpos($seg, "\n" . $sp24 . '<div class="flex-container">');
    $k = strrpos($seg, '<div class="c20"></div>' . "\n\n");
    if ($start === false || $k === false) {
        return null;
    }

    return substr($seg, $start, $k + strlen('<div class="c20"></div>' . "\n\n") - $start);
}

$targets = [
    46 => ['tin-tuc', 9],
    58 => ['goc-trang-tri', 2],
    59 => ['goc-tu-van', 3],
    60 => ['meo-hay', 2],
    63 => ['tin-san-pham', 3],
];

$fail = 0;
$pass = 0;
foreach ($targets as $idc => [$slug, $pages]) {
    $all = newsRows($mysqli, $idc);
    $perPage = NewsLister::PER_PAGE;
    $total = count($all);
    $nPages = max(1, (int) ceil($total / $perPage));
    echo "cat $idc ($slug): rows=$total pages=$nPages\n";

    for ($p = 1; $p <= $pages; $p++) {
        $slice = array_slice($all, ($p - 1) * $perPage, $perPage);
        $got = NewsLister::itemsHtml($slice);
        $file = $root . '/live-mirror/pages/' . ($p === 1 ? $slug : $slug . '-page-' . $p) . '.html';
        $want = liveItems($file, $sp24);
        if ($want === null) {
            echo "  p$p: MIRROR MISSING ($file)\n";
            $fail++;
            continue;
        }
        if ($got === $want) {
            $pass++;
            echo "  p$p: OK (" . strlen($got) . " B)\n";
        } else {
            $fail++;
            $n = min(strlen($got), strlen($want));
            $at = 0;
            while ($at < $n && $got[$at] === $want[$at]) {
                $at++;
            }
            echo "  p$p: DIFF got=" . strlen($got) . " want=" . strlen($want) . " at=$at\n";
            echo "    got : " . var_export(substr($got, max(0, $at - 60), 200), true) . "\n";
            echo "    want: " . var_export(substr($want, max(0, $at - 60), 200), true) . "\n";
        }
    }
}

echo "\npass=$pass fail=$fail\n";
exit($fail === 0 ? 0 : 1);
