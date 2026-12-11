#!/usr/bin/env python3
"""Verify chi tiết sản phẩm: curl local vs live-mirror (raw bytes).

Mapping mirror file ← DB: {caturl}_{url}.html.html (đúng extract_gallery).

Usage: python3 scripts/verify_detail_pages.py [limit]
"""
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MIRROR = ROOT / 'live-mirror' / 'pages'
HOST = 'https://xanhvina.localhost'


def db_rows(sql: str) -> list[list[str]]:
    r = subprocess.run(
        ['mysql', '-uroot', '-proot', '--default-character-set=utf8mb4', 'xanhvina',
         '-B', '-N', '-e', sql],
        capture_output=True,
    )
    out = []
    for line in r.stdout.decode('utf-8', 'replace').splitlines():
        if line:
            out.append(line.split('\t'))
    return out


def main() -> None:
    limit = int(sys.argv[1]) if len(sys.argv) > 1 else 0

    cat_url = {row[0]: row[1].strip('/') for row in db_rows(
        'SELECT id_category, url FROM category')}
    products = db_rows('SELECT id_category, url FROM product WHERE active=1')

    targets = []
    for idc, url in products:
        cu = cat_url.get(idc, '')
        f = MIRROR / f'{cu}_{url}.html'  # url đã gồm .html → file = {cu}_{url}.html
        if f.exists():
            targets.append((cu, url, f))

    ok = 0
    fails = []
    checked = 0
    for cu, url, f in targets:
        r = subprocess.run(
            ['curl', '-sk', '-o', '/dev/null', '-w', '%{http_code}',
             f'{HOST}/{cu}/{url}'],
            capture_output=True,
        )
        if r.stdout.decode() != '200':
            fails.append((f'{cu}/{url}', -1, 0, 0, b'HTTP ' + r.stdout, b''))
            checked += 1
            continue
        r = subprocess.run(['curl', '-sk', f'{HOST}/{cu}/{url}'], capture_output=True)
        local = r.stdout
        mirror = f.read_bytes()
        checked += 1
        if local == mirror:
            ok += 1
        else:
            n = min(len(local), len(mirror))
            i = 0
            while i < n and local[i] == mirror[i]:
                i += 1
            fails.append((f'{cu}/{url}', i, len(local), len(mirror),
                          local[max(0, i - 60):i + 120],
                          mirror[max(0, i - 60):i + 120]))
        if limit and checked >= limit:
            break
        if checked % 25 == 0 and checked:
            print(f'  ... {checked} checked, {ok} ok, {len(fails)} fail', flush=True)

    print(f'\n{ok}/{checked} byte-identical ({len(targets)} mirrors matched)')
    for url, i, la, ma, lt, mt in fails[:20]:
        print(f'FAIL {url} diff@{i} lens={la}/{ma}')
        print(f'  L: {lt!r}')
        print(f'  M: {mt!r}')


if __name__ == '__main__':
    main()
