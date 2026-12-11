<?php
declare(strict_types=1);
// So sánh intro_list trong DB với đoạn text trong mirror (theo href trên list).
$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');
$res = $db->query("SELECT url, id_category, intro_list FROM news WHERE active=1");
$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[$r['url']] = $r['intro_list'];
}

$PREFIX = '<div class="newscat-intro text-line-4 m-text-line-3">';
$files = glob('live-mirror/pages/*.html');
$seen = [];
$bad = 0;
$ok = 0;
foreach ($files as $f) {
    $s = file_get_contents($f);
    if (strpos($s, $PREFIX) === false) {
        continue;
    }
    $i = strpos($s, '<div class="newslist">');
    if ($i === false) {
        continue;
    }
    $j = strpos($s, '<div class="flex_center">', $i);
    $seg = substr($s, $i, $j === false ? null : $j - $i);
    $pos = 0;
    while (($a = strpos($seg, $PREFIX, $pos)) !== false) {
        $a0 = $a + strlen($PREFIX);
        $b = strpos($seg, "\n" . str_repeat(' ', 32) . '</div>', $a0);
        if ($b === false) {
            break;
        }
        $raw = substr($seg, $a0, $b - $a0); // \n + 36sp + IL(+\n +32sp stripped later)
        // lấy href của item chứa đoạn này để map sang DB
        $itemStart = strrpos(substr($seg, 0, $a), '<a href="');
        $href = '';
        if ($itemStart !== false) {
            $hs = strpos($seg, '"', $itemStart + 9) ;
            $href = substr($seg, $itemStart + 9, $hs - ($itemStart + 9));
        }
        $slug = $href === '' ? '?' : substr($href, strrpos($href, '/') + 1);
        $dbIl = $rows[$slug] ?? null;
        // raw = "\n" + 36sp + IL  (IL đã gồm ký tự đầu là \n nếu có)
        $lead = "\n" . str_repeat(' ', 36);
        if ($dbIl === null) {
            echo "NO DB ROW for $slug (in " . basename($f) . ")\n";
            $bad++;
        } elseif (substr($raw, 0, strlen($lead)) === $lead && substr($raw, strlen($lead)) === $dbIl) {
            $ok++;
        } else {
            $bad++;
            if ($bad <= 8) {
                echo "MISMATCH $slug in " . basename($f) . "\n";
                echo "  raw len=" . strlen($raw) . " db len=" . strlen($dbIl) . "\n";
                echo "  raw head: " . var_export(substr($raw, 0, 70), true) . "\n";
                echo "  db  head: " . var_export(substr($dbIl, 0, 70), true) . "\n";
                $t = min(strlen($raw), strlen($dbIl));
                $at = 0;
                $r2 = substr($raw, strlen($lead));
                $t = min(strlen($r2), strlen($dbIl));
                while ($at < $t && $r2[$at] === $dbIl[$at]) {
                    $at++;
                }
                echo "  diff at $at: raw=" . var_export(substr($r2, max(0, $at - 30), 90), true) . "\n";
                echo "             db =" . var_export(substr($dbIl, max(0, $at - 30), 90), true) . "\n";
            }
        }
        $seen[$slug] = true;
        $pos = $b;
    }
}
echo "ok=$ok bad=$bad seen=" . count($seen) . "\n";
