#!/usr/bin/env python3
"""Harvest `product.intro` from the live mirror.

The legacy card markup wraps the intro in an HTML comment:

    <!--   <div class="producthot-item__intro text-line-2">{intro}</div>-->

That text is the raw `product.intro` column (entities and line breaks kept
verbatim, values are truncated by the CMS with a trailing "... "). The detail
pages / meta descriptions do not carry it, so we read it straight from every
card rendered on every mirrored page and write it back.

Usage:
    python3 scripts/scrape_card_intro.py [--dry-run]
"""

from __future__ import annotations

import argparse
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
MYSQL = ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina"]

CARD_BLOCK = re.compile(r'<div class="producthome-item">.*?(?=<div class="cell-|\Z)', re.S)
COMMENT = re.compile(
    r'<!--\s*<div class="producthot-item__intro text-line-2">(.*?)</div>-->', re.S)
LINK = re.compile(r'<a href="([^"]+)" class="img-shine">')


def sql(query: str) -> list[list[str]]:
    out = subprocess.run(MYSQL + ["-N", "-B", "-e", query], capture_output=True, text=True)
    if out.returncode != 0:
        raise SystemExit(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines() if line != ""]


def norm(url: str) -> str:
    slug = url.rstrip("/").split("/")[-1]
    return slug if slug.endswith(".html") else slug + ".html"


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()

    intro: dict[str, str] = {}
    for name in sorted(os.listdir(PAGES)):
        if not name.endswith(".html"):
            continue
        html = open(os.path.join(PAGES, name), encoding="utf-8", errors="replace").read()
        if "producthot-item__intro" not in html:
            continue
        for block in CARD_BLOCK.finditer(html):
            seg = block.group(0)
            link = LINK.search(seg)
            comment = COMMENT.search(seg)
            if link is None or comment is None:
                continue
            intro.setdefault(norm(link.group(1)), comment.group(1))

    if not intro:
        raise SystemExit("no card intros found")

    updates = []
    for (pid, url, old) in sql("SELECT id_product, url, IFNULL(intro,'') FROM product;"):
        slug = norm(url)
        if slug in intro and intro[slug] != old:
            updates.append((pid, intro[slug]))

    print("harvested=%d  products=%d  updates=%d" % (len(intro), len(sql("SELECT id_product FROM product")), len(updates)))
    if args.dry_run:
        for pid, value in updates[:5]:
            print("  pid=%s -> %r" % (pid, value[:120]))
        print("--dry-run: nothing written")
        return 0

    for pid, value in updates:
        sql("UPDATE product SET intro='%s' WHERE id_product=%d;" % (value.replace("'", "''"), int(pid)))
    print("applied %d updates" % len(updates))
    return 0


if __name__ == "__main__":
    sys.exit(main())
