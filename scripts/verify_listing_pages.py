#!/usr/bin/env python3
"""Byte-compare listing pages (all mirror pages) against our server.

Regions checked per page:
  - ld+json block
  - cards region (first c30/flex-container .. closing)
  - paging region
  - breadcrumb
"""
from __future__ import annotations

import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
BASE = "https://xanhvina.localhost"


def fetch(path: str) -> str | None:
    r = subprocess.run(
        ["curl", "-sk", "--max-time", "45", "-w", "\n%{http_code}", BASE + path],
        capture_output=True,
    )
    text = r.stdout.decode("utf-8", errors="replace")
    body, _, code = text.rpartition("\n")
    return body if code.strip() == "200" else None


def region_ldjson(s: str) -> str | None:
    i = s.find('type="application/ld+json"')
    if i < 0:
        return None
    a = s.rfind("<script", 0, i)
    b = s.find("</script>", i) + len("</script>")
    return s[a:b]


def region_cards(s: str) -> str | None:
    a = s.find('<div class="c30"></div>\n                <div class="flex-container">')
    if a < 0:
        # empty category: no cards region
        return "" if 'class="producthome-item"' not in s else None
    b = s.find('<div class="c30"></div>', a + 50)
    return s[a:b]


def region_paging(s: str) -> str | None:
    i = s.find('class="pagination"')
    if i < 0:
        return ""
    a = s.rfind("<div", 0, i)
    b = s.find("</div>", s.find("</ul>", i))
    if b < 0:
        return None
    b = s.find("</div>", b + 6) + len("</div>")
    return s[a:b]


def region_crumb(s: str) -> str | None:
    i = s.find("breadcrumb")
    if i < 0:
        return None
    a = s.rfind("<", 0, i)
    b = s.find("</ul>", i)
    if b < 0:
        return None
    return s[a:b + 5]


def main() -> int:
    names = sorted(
        n for n in os.listdir(PAGES)
        if n.endswith(".html") and not n.endswith(".html.html")
        and re.match(r"^(.*?)(?:-page-\d+)?\.html$", n)
    )
    # only listing pages: category urls
    r = subprocess.run(
        ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina",
         "-N", "-B", "-e", "SELECT url FROM categories;"],
        capture_output=True, text=True,
    )
    cat_slugs = {u.strip().strip("/").split("/")[-1] for u in r.stdout.splitlines() if u.strip()}
    targets = []
    for n in names:
        m = re.match(r"^(.*?)(?:-page-(\d+))?\.html$", n)
        if m.group(1) in cat_slugs:
            targets.append((m.group(1), int(m.group(2) or 1), n))

    fails = 0
    checked = 0
    for slug, pageno, name in targets:
        path = f"/{slug}/" if pageno == 1 else f"/{slug}/page-{pageno}/"
        mirror = open(os.path.join(PAGES, name), encoding="utf-8", errors="replace").read()
        ours = fetch(path)
        if ours is None:
            print(f"FAIL {path} (HTTP != 200)")
            fails += 1
            continue
        checked += 1
        diffs = []
        for label, fn in (("ld", region_ldjson), ("cards", region_cards),
                          ("paging", region_paging), ("crumb", region_crumb)):
            a, b = fn(mirror), fn(ours)
            if a != b:
                diffs.append(label)
        if diffs:
            fails += 1
            print(f"FAIL {path}: {','.join(diffs)}")
            for label, fn in (("ld", region_ldjson), ("cards", region_cards),
                              ("paging", region_paging), ("crumb", region_crumb)):
                a, b = fn(mirror), fn(ours)
                if a != b:
                    # first divergence
                    n = min(len(a or ""), len(b or ""))
                    i = next((k for k in range(n) if (a or "")[k] != (b or "")[k]), n)
                    print(f"   {label}: mirror len={len(a or '')} ours len={len(b or '')} first diff @{i}")
                    if a is None or b is None:
                        print(f"     mirror={'None' if a is None else 'ok'} ours={'None' if b is None else 'ok'}")
                    else:
                        print(f"     mirror: {a[max(0,i-60):i+80]!r}")
                        print(f"     ours  : {b[max(0,i-60):i+80]!r}")
        else:
            print(f"OK   {path}")

    print(f"\nchecked={checked} fails={fails}")
    return 1 if fails else 0


if __name__ == "__main__":
    sys.exit(main())
