#!/usr/bin/env python3
"""Diff byte-truth 5 trang listing tin tức (local https://xanhvina.localhost) với live-mirror.

Usage: python3 scripts/verify_news_pages.py [cat-slug ...]
"""
import difflib
import subprocess
import sys
import pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent
MIRROR = ROOT / "live-mirror" / "pages"
HOST = "https://xanhvina.localhost"

TARGETS = [
    ("tin-tuc", 9),
    ("goc-trang-tri", 2),
    ("goc-tu-van", 3),
    ("meo-hay", 1),
    ("tin-san-pham", 2),
]


def fetch(path: str) -> bytes:
    p = subprocess.run(
        ["curl", "-sk", "--max-time", "180", HOST + path],
        capture_output=True,
    )
    return p.stdout


def main() -> int:
    only = set(sys.argv[1:])
    fails = 0
    total = 0
    for slug, pages in TARGETS:
        if only and slug not in only:
            continue
        for n in range(1, pages + 1):
            mirror = MIRROR / (f"{slug}.html" if n == 1 else f"{slug}-page-{n}.html")
            if not mirror.exists():
                print(f"  SKIP {slug} p{n} (mirror missing)")
                continue
            path = f"/{slug}/" if n == 1 else f"/{slug}/page-{n}/"
            total += 1
            a = mirror.read_bytes()          # bytes: GIỮ \r\n (không universal-newline)
            b = fetch(path)
            if a == b:
                print(f"  OK   {path} ({len(b)} B)")
                continue
            fails += 1
            ta = a.decode("utf-8", "replace")
            tb = b.decode("utf-8", "replace")
            sm = difflib.SequenceMatcher(None, ta, tb, autojunk=True)
            ops = [o for o in sm.get_opcodes() if o[0] != "equal"]
            print(f"  FAIL {path} lens {len(a)} vs {len(b)} — {len(ops)} ops")
            for tag, i1, i2, j1, j2 in ops[:8]:
                print(f"      {tag} {ta[i1:i2][:160]!r} => {tb[j1:j2][:160]!r}")
    print(f"\n{total - fails}/{total} byte-identical")
    return 1 if fails else 0


if __name__ == "__main__":
    sys.exit(main())
