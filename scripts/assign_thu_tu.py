#!/usr/bin/env python3
"""Rebuild `product.thu_tu` (+ `groupcat`) so listing pages reproduce the live site.

The live mirror (live-mirror/pages) is the source of truth: every category
listing page shows its products in a specific order. The old CMS lists with
`ORDER BY thu_tu DESC, name ASC`, so we derive one global order (topological
sort of every observed pairwise constraint) and write it back as `thu_tu`.

`groupcat` is reconstructed too: a product shown on a category page whose own
category is NOT inside that category's subtree is tagged `:<id>:` (that is how
the legacy query `id_category IN (...) OR groupcat LIKE '%:idc:%'` selects it).

Usage:
    python3 scripts/assign_thu_tu.py [--dry-run] [--mysql-args "..."]
"""

from __future__ import annotations

import argparse
import os
import re
import subprocess
import sys
from collections import defaultdict

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
MYSQL = ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina"]


def sql(query: str) -> list[list[str]]:
    out = subprocess.run(MYSQL + ["-N", "-B", "-e", query], capture_output=True, text=True)
    if out.returncode != 0:
        raise SystemExit(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines() if line != ""]


def norm(url: str) -> str:
    slug = url.rstrip("/").split("/")[-1]
    return slug if slug.endswith(".html") else slug + ".html"


def subtree(cats: dict[int, int], root: int) -> set[int]:
    out = {root}
    changed = True
    while changed:
        changed = False
        for cid, parent in cats.items():
            if parent in out and cid not in out:
                out.add(cid)
                changed = True
    return out


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--base", type=int, default=1000, help="thu_tu of the first product")
    args = ap.parse_args()

    cats: dict[int, int] = {}
    cat_url: dict[int, str] = {}
    for cid, parent, url in sql("SELECT id_category, parentid, url FROM category;"):
        cats[int(cid)] = int(parent)
        cat_url[int(cid)] = url if url.startswith("/") else "/" + url

    active = {int(cid): int(n) for cid, n in sql(
        "SELECT id_category, COUNT(*) FROM product WHERE active=1 GROUP BY id_category;")}

    # ---- 1. read every product listing page -----------------------------
    # file name -> (category path, page number): "flashsale-page-2.html"
    # belongs to /flashsale/ and appends after "flashsale.html".
    files: list[tuple[str, int, str]] = []
    for name in os.listdir(PAGES):
        if not name.endswith(".html") or name.endswith(".html.html"):
            continue
        m = re.match(r"^(.*?)(?:-page-(\d+))?\.html$", name)
        if not m:
            continue
        base, pageno = m.group(1), int(m.group(2) or 1)
        files.append(("/" + base + "/", pageno, name))
    pages: dict[str, list[str]] = {}          # category url -> ordered slugs
    for path, _pageno, name in sorted(files):
        if path not in set(cat_url.values()):
            continue
        html = open(os.path.join(PAGES, name), encoding="utf-8", errors="replace").read()
        seen: list[str] = pages.setdefault(path, [])
        for href in re.findall(r'<a href="([^"]+)" class="img-shine"', html):
            slug = norm(href)
            if slug not in seen:
                seen.append(slug)

    if not pages:
        raise SystemExit("no listing pages found in live-mirror/pages")

    # ---- 2. constraints -------------------------------------------------
    edges: dict[str, set[str]] = defaultdict(set)
    nodes: set[str] = set()
    for path, slugs in pages.items():
        nodes.update(slugs)
        for a, b in zip(slugs, slugs[1:]):
            edges[a].add(b)

    # a full page (15 items) means everything else in the selection sorts after
    cid_of = {url: cid for cid, url in cat_url.items()}
    for path, slugs in pages.items():
        if len(slugs) < 15:
            continue
        cid = cid_of[path]
        st = subtree(cats, cid)
        shown = set(slugs)
        rest = sql("SELECT url FROM product WHERE active=1 AND id_category IN (%s);"
                   % ",".join(str(c) for c in st))
        for (url,) in rest:
            slug = norm(url)
            if slug not in shown:
                nodes.add(slug)
                edges[slugs[-1]].add(slug)

    # ---- 3. topological sort -------------------------------------------
    indeg = {n: 0 for n in nodes}
    for a, targets in edges.items():
        for b in targets:
            indeg[b] += 1
    ready = sorted(n for n, d in indeg.items() if d == 0)
    order: list[str] = []
    while ready:
        node = ready.pop(0)
        order.append(node)
        for target in sorted(edges.get(node, ())):
            indeg[target] -= 1
            if indeg[target] == 0:
                ready.append(target)
                ready.sort()
    if len(order) != len(nodes):
        raise SystemExit("constraint graph has a cycle (%d/%d)" % (len(order), len(nodes)))

    # ---- 4. thu_tu ------------------------------------------------------
    base = args.base
    thu_tu: dict[str, int] = {slug: base - i for i, slug in enumerate(order)}
    free = base - len(order) - 1
    for (pid, url) in sql("SELECT id_product, url FROM product WHERE active=1 ORDER BY id_product;"):
        slug = norm(url)
        if slug not in thu_tu:
            thu_tu[slug] = free
            free -= 1

    # ---- 5. groupcat ----------------------------------------------------
    groupcat: dict[str, set[int]] = defaultdict(set)
    own_cat: dict[str, int] = {}
    for url, category in sql("SELECT url, id_category FROM product WHERE active=1;"):
        own_cat[norm(url)] = int(category)
    for path, slugs in pages.items():
        cid = cid_of[path]
        st = subtree(cats, cid)
        # a product on this page that does NOT belong to the subtree is tagged
        for slug in slugs:
            category = own_cat.get(slug)
            if category is not None and category not in st:
                groupcat[slug].add(cid)

    # product-category ids are fully re-derived from the (now complete) live
    # pages; ids of NON-product categories in the old value are preserved.
    prod_cats = {int(cid) for (cid,) in sql(
        "SELECT id_category FROM category WHERE data_type='product';")}

    # ---- 6. report / apply ---------------------------------------------
    updates = []
    for (pid, url, old_thu, old_gc) in sql(
            "SELECT id_product, url, thu_tu, IFNULL(groupcat,'') FROM product;"):
        slug = norm(url)
        new_thu = thu_tu.get(slug, free)
        old_ids = {int(x) for x in re.findall(r":(\d+):", old_gc)}
        new_ids = groupcat.get(slug, set()) | (old_ids - prod_cats)
        tags = "".join(":%d:" % c for c in sorted(new_ids))
        if int(old_thu) != new_thu or tags != old_gc:
            updates.append((pid, new_thu, tags, slug))

    print("pages=%d  constraints=%d  ordered=%d  updates=%d"
          % (len(pages), sum(len(v) for v in edges.values()), len(order), len(updates)))

    if args.dry_run:
        print("--dry-run: nothing written")
        return 0

    for pid, value, gc, _slug in updates:
        sql("UPDATE product SET thu_tu=%d, groupcat=%s WHERE id_product=%d;"
            % (value, ("'%s'" % gc.replace("'", "''")) if gc else "NULL", int(pid)))
    print("applied %d product updates" % len(updates))

    # sanity: every listing page must be reproduced by `ORDER BY thu_tu DESC`
    bad = 0
    for path, slugs in pages.items():
        cid = cid_of[path]
        st = subtree(cats, cid)
        rows = sql("SELECT url FROM product WHERE active=1 AND (id_category IN (%s) OR groupcat LIKE '%%:%d:%%') "
                   "ORDER BY thu_tu DESC, name ASC LIMIT %d;"
                   % (",".join(str(c) for c in st), cid, max(15, len(slugs))))
        got = [norm(u) for (u,) in rows]
        if got[: len(slugs)] != slugs:
            bad += 1
            print("  MISMATCH", path)
            print("     live:", slugs[:8])
            print("     got :", got[:8])
    print("listing pages verified: %d/%d" % (len(pages) - bad, len(pages)))

    return 0 if bad == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
