<?php

declare(strict_types=1);

/** Trích meta tags (dòng sau End Meta Pixel Code) từ mirror → product.tags. */
$db = new mysqli('localhost', 'root', 'root', 'xanhvina');
$db->set_charset('utf8mb4');

$prods = [];
$r = $db->query('SELECT id_product, url FROM product');
while ($x = $r->fetch_assoc()) {
    $prods[$x['url']] = (int) $x['id_product'];
}

$anchor = "End Meta Pixel Code -->\n\n        ";
$upd = $db->prepare('UPDATE product SET tags=? WHERE id_product=?');
$n = 0;
foreach (glob(__DIR__ . '/../live-mirror/pages/*.html.html') ?: [] as $f) {
    $b = file_get_contents($f);
    $i = strpos($b, $anchor);
    if ($i === false) {
        continue;
    }
    $c = substr($b, $i + strlen($anchor));
    $j = strpos($c, "\n");
    if ($j === false) {
        continue;
    }
    $line = substr($c, 0, $j);
    if (trim($line) === '') {
        continue;
    }
    $bn = basename($f);
    $stem = substr($bn, 0, -5); // {cat}_{url}.html  hoặc {url}.html
    $url = null;
    if (isset($prods[$stem])) {
        $url = $stem;
    } else {
        foreach ($prods as $u => $id) {
            if (str_ends_with($stem, '_' . $u)) {
                $url = $u;
                break;
            }
        }
    }
    if ($url === null) {
        echo 'SKIP (not product): ' . $bn . "\n";
        continue;
    }
    $id = $prods[$url];
    $upd->bind_param('si', $line, $id);
    $upd->execute();
    $n++;
    echo 'TAGS id=' . $id . ' ' . $url . ' = ' . json_encode($line) . "\n";
}
echo "updated=$n\n";
