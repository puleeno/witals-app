#!/usr/bin/env python3
"""Fetch every live listing page for every product category into live-mirror/pages.

For each category with data_type='product':
  - GET {url}page-1/ (i.e. {url}) to learn the page count from the pager
  - download all pages, saving them as {slug}.html (p1) / {slug}-page-N.html

Mirrors are the byte-truth used by assign_thu_tu.py and the parity checks.
"""

from __future__ import annotations

import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
MYSQL = ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina"]
LIVE = "https://xanhvina.com"


def sql(query: str) -> list[list[str]]:
    out = subprocess.run(MYSQL + ["-N", "-B", "-e", query], capture_output=True, text=True)
    if out.returncode != 0:
        raise SystemExit(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines() if line]


def fetch(path: str) -> str | None:
    r = subprocess.run(
        ["curl", "-sk", "--max-time", "45", "-w", "\n%{http_code}", LIVE + path],
        capture_output=True,
    )
    text = r.stdout.decode("utf-8", errors="replace")
    body, _, code = text.rpartition("\n")
    if code.strip() != "200":
        return None
    return body


def page_count(body: str) -> int:
    # double-right arrow always links to the LAST page (works even when the
    # visible number window only shows 1..8)
    m = re.search(
        r"<a href='[^']*/page-(\d+)/'\s+class='[^']*'><span><strong>\s*"
        r"<i class='fa fa-angle-double-right",
        body,
    )
    if m:
        return int(m.group(1))
    nums = re.findall(r"pagination-item' >&nbsp;<span>(\d+)</span>", body)
    return max(map(int, nums)) if nums else 1


def main() -> int:
    cats = sql("SELECT url FROM category WHERE active=1 AND data_type='product' ORDER BY id_category")
    os.makedirs(PAGES, exist_ok=True)
    saved = failed = 0
    for (url,) in cats:
        slug = url.strip("/")
        total = None
        for p in range(1, 500):
            path = url if p == 1 else f"{url}page-{p}/"
            body = fetch(path)
            if body is None:
                if p == 1:
                    print(f"FAIL p1 {url}")
                    failed += 1
                break
            if total is None:
                total = page_count(body)
            name = f"{slug}.html" if p == 1 else f"{slug}-page-{p}.html"
            dest = os.path.join(PAGES, name)
            old = open(dest, encoding="utf-8", errors="replace").read() if os.path.exists(dest) else None
            if old != body:
                with open(dest, "w", encoding="utf-8") as fh:
                    fh.write(body)
                saved += 1
            if p >= total:
                break
        print(f"{url} pages={total}")
    print(f"saved/updated: {saved}, failed: {failed}")
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
