<?php
declare(strict_types=1);
spl_autoload_register(static function (string $c): void {
    $ns = 'Modules\\Pages\\';
    if (str_starts_with($c, $ns)) {
        $f = 'modules/pages/src/' . str_replace('\\', '/', substr($c, strlen($ns))) . '.php';
        if (file_exists($f)) {
            require $f;
        }
    }
});

use Modules\Pages\Support\NewsLister;

$sp24 = str_repeat(' ', 24);
$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');
$res = $db->query("SELECT * FROM news WHERE active=1 AND (id_category IN (46) OR groupcat LIKE '%:46:%') ORDER BY thu_tu DESC, name ASC");
$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
$slice = array_slice($rows, 0, 20);
$got = NewsLister::itemsHtml($slice);

$s = file_get_contents('live-mirror/pages/tin-tuc.html');
$i = strpos($s, '<div class="newslist">');
$j = strpos($s, '<div class="flex_center">', $i);
$seg = substr($s, $i, $j - $i);
$start = strpos($seg, "\n" . $sp24 . '<div class="flex-container">');
$k = strrpos($seg, '<div class="c20"></div>' . "\n\n");
$want = substr($seg, $start, $k + strlen('<div class="c20"></div>' . "\n\n") - $start);

$ga = explode($sp24 . '<div class="flex-container">', $got);
$wa = explode($sp24 . '<div class="flex-container">', $want);
echo 'got parts=' . count($ga) . ' want parts=' . count($wa) . "\n";
foreach ($wa as $idx => $w) {
    if (!isset($ga[$idx])) {
        echo "part $idx missing in got\n";
        continue;
    }
    $g = $ga[$idx];
    if ($g === $w) {
        echo "part $idx OK\n";
        continue;
    }
    $n = min(strlen($g), strlen($w));
    $at = 0;
    while ($at < $n && $g[$at] === $w[$at]) {
        $at++;
    }
    echo "part $idx DIFF at $at  glen=" . strlen($g) . ' wlen=' . strlen($w) . "\n";
    echo '  got  bytes: ' . var_export(substr($g, $at, 12), true) . ' ord=' . implode(',', array_map('ord', str_split(substr($g, $at, 12)))) . "\n";
    echo '  want bytes: ' . var_export(substr($w, $at, 12), true) . ' ord=' . implode(',', array_map('ord', str_split(substr($w, $at, 12)))) . "\n";
    echo '  got : ' . var_export(substr($g, max(0, $at - 50), 150), true) . "\n";
    echo '  want: ' . var_export(substr($w, max(0, $at - 50), 150), true) . "\n";
    $g2 = substr($g, $at + 1);
    $w2 = substr($w, $at + 1);
    $n2 = min(strlen($g2), strlen($w2));
    $at2 = 0;
    while ($at2 < $n2 && $g2[$at2] === $w2[$at2]) {
        $at2++;
    }
    if ($at2 < $n2) {
        echo '  2nd got : ' . var_export(substr($g2, max(0, $at2 - 40), 130), true) . "\n";
        echo '  2nd want: ' . var_export(substr($w2, max(0, $at2 - 40), 130), true) . "\n";
    }
}
