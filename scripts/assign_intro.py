#!/usr/bin/env python3
"""Harvest `product.intro` (the card text) from the live mirror.

Card markup on live (three templates, `{v}` = stored `product.intro`):

  homepage:  <!--   <div class="producthot-item__intro text-line-2">{f(v)}</div>-->
  listing:   <!--    <div class="producthot-item__intro text-line-2">{v} </div>  -->
  detail:    <!--   <div class="producthot-item__intro text-line-2">\\n{32sp}{v}\\n{28sp}</div> -->

`f(v)` truncates to the first 31 space-separated tokens and appends
"&nbsp;... " when more tokens follow, after strip()ping the value and
appending one space:

    f(v) = trunc31(strip(v) + " ")

Verified against all 38 distinct homepage cards.

Usage:
    python3 scripts/assign_intro.py [--dry-run]
"""

from __future__ import annotations

import argparse
import collections
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
MYSQL = ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina"]

PAT = re.compile(r'<!--\s*<div class="producthot-item__intro text-line-2">(.*?)</div>\s*-->', re.S)
LINK = re.compile(r'<a href="([^"]+)" class="img-shine">')
BLOCK = re.compile(r'<div class="producthome-item">.*?(?=<div class="cell-|<div class="producthome-item">|\Z)', re.S)
JSONLD_PRODUCT = re.compile(r'"@type"\s*:\s*"Product"')

DETAIL_LEAD = "\n" + " " * 32
DETAIL_TRAIL = "\n" + " " * 28


def sql(query: str) -> list[list[str]]:
    out = subprocess.run(MYSQL + ["-N", "-B", "-e", query], capture_output=True, text=True)
    if out.returncode != 0:
        raise SystemExit(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines() if line != ""]


def norm(url: str) -> str:
    slug = url.rstrip("/").split("/")[-1]
    return slug if slug.endswith(".html") else slug + ".html"


def captures(path: str) -> dict[str, str]:
    html = open(path, encoding="utf-8", errors="replace").read()
    out: dict[str, str] = {}
    for blk in BLOCK.finditer(html):
        seg = blk.group(0)
        link, comment = LINK.search(seg), PAT.search(seg)
        if link and comment:
            out[norm(link.group(1))] = comment.group(1)
    return out


def trunc31(value: str) -> str:
    tokens = value.split(" ")
    return " ".join(tokens[:31]) + ("&nbsp;... " if len(tokens) > 31 else "")


def home_excerpt(value: str) -> str:
    return trunc31(value.strip() + " ")


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--dump", help="write harvested values to this JSON file")
    args = ap.parse_args()

    caturls = {row[0] if row[0].startswith("/") else "/" + row[0]
               for row in sql("SELECT url FROM category;")}

    home = captures(os.path.join(PAGES, "index.html"))

    listing_caps: dict[str, dict[str, str]] = {}
    detail_caps: dict[str, dict[str, str]] = {}
    for name in sorted(os.listdir(PAGES)):
        if not name.endswith(".html") or name == "index.html":
            continue
        path = os.path.join(PAGES, name)
        head = open(path, encoding="utf-8", errors="replace").read(4_000_000)
        if "producthot-item__intro" not in head:
            continue
        caps = captures(path)
        if not caps:
            continue
        full = head if '"@type": "Product"' in head else open(path, encoding="utf-8", errors="replace").read()
        if JSONLD_PRODUCT.search(full):
            detail_caps[name] = caps
        else:
            # listing pages: {slug}.html or {slug}-page-{n}.html
            base = re.sub(r"-page-\d+$", "", name[: -len(".html")])
            if "/" + base + "/" in caturls:
                listing_caps[name] = caps

    # ---- listing pages: value = group minus the template trailing space ---
    values: dict[str, list[tuple[str, str]]] = collections.defaultdict(list)
    no_space: list[str] = []
    for name, caps in listing_caps.items():
        for slug, group in caps.items():
            if not group.endswith(" "):
                no_space.append("%s:%s" % (name, slug))
            values[slug].append(("L:" + name, group[:-1] if group.endswith(" ") else group))
    if no_space:
        print("listing groups without template space:", len(no_space), no_space[:5])

    listing_of = {slug: cands[0][1] for slug, cands in values.items()}

    # ---- detail pages: strip template lead/trail --------------------------
    overlap = overlap_ok = 0
    detail_values: dict[tuple[str, str], str] = {}
    detail_bad = 0
    for name, caps in detail_caps.items():
        for slug, group in caps.items():
            if group.startswith(DETAIL_LEAD) and group.endswith(DETAIL_TRAIL):
                core = group[len(DETAIL_LEAD):-len(DETAIL_TRAIL)]
            else:
                detail_bad += 1
                continue
            detail_values[(name, slug)] = core
            if slug in listing_of:
                overlap += 1
                if core == listing_of[slug]:
                    overlap_ok += 1
    print("pages: listing=%d detail=%d | detail groups off-template=%d | overlap match: %d/%d"
          % (len(listing_caps), len(detail_caps), detail_bad, overlap_ok, overlap))

    for (name, slug), core in detail_values.items():
        if slug not in listing_of:
            values[slug].append(("D:" + name, core))

    # ---- one value per product -------------------------------------------
    intro: dict[str, str] = {}
    conflicts: list[str] = []
    for slug, cands in values.items():
        distinct = sorted({v for _, v in cands})
        if len(distinct) == 1:
            intro[slug] = distinct[0]
        elif slug in home:
            ok = [v for v in distinct if home_excerpt(v) == home[slug]]
            if len(ok) == 1:
                intro[slug] = ok[0]
            else:
                conflicts.append(slug)
                intro[slug] = min(distinct, key=len)
        else:
            conflicts.append(slug)
            intro[slug] = min(distinct, key=len)

    # ---- round-trip on homepage ------------------------------------------
    bad = 0
    for slug, hv in home.items():
        v = intro.get(slug)
        if v is None:
            print("  MISSING value for homepage product", slug)
            bad += 1
        elif home_excerpt(v) != hv:
            print("  ROUNDTRIP FAIL", slug)
            print("     home:", repr(hv[:110]))
            print("     got :", repr(home_excerpt(v)[:110]))
            bad += 1
    print("homepage round-trip: %d/%d" % (len(home) - bad, len(home)))
    if conflicts:
        print("cross-page conflicts:", len(conflicts), conflicts[:5])

    if args.dump:
        json.dump(intro, open(args.dump, "w"), ensure_ascii=False, indent=0)
        print("dumped %d values to %s" % (len(intro), args.dump))

    # ---- diff against DB --------------------------------------------------
    updates = []
    for (pid, url, old) in sql("SELECT id_product, url, IFNULL(intro,'') FROM product;"):
        slug = norm(url)
        if slug in intro and intro[slug] != old:
            updates.append((pid, intro[slug]))
    print("harvested=%d  updates=%d" % (len(intro), len(updates)))

    if args.dry_run:
        for pid, value in updates[:3]:
            print("  pid=%s -> %r" % (pid, value[:110]))
        print("--dry-run: nothing written")
        return 0 if bad == 0 else 1

    if bad:
        print("refusing to write: round-trip failures")
        return 1

    for pid, value in updates:
        sql("UPDATE product SET intro='%s' WHERE id_product=%d;" % (value.replace("'", "''"), int(pid)))
    print("applied %d updates" % len(updates))
    return 0


if __name__ == "__main__":
    sys.exit(main())
