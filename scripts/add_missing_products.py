#!/usr/bin/env python3
"""Insert the 10 products that exist on the live site but are missing from our DB.

Data sources (byte-truth):
  - listing card in live-mirror/pages  -> name (alt), intro, prices, thumb, href
  - live detail page (fetched now, saved as mirror for later detail work)
      -> <title>/meta description/keywords
  - public/uploaded/**                 -> original image path (inverse of thumb rule)

Price mapping (rule A, verified by proto_cards.py):
  old = ((fmt(priceN) if priceN>0 else '') + ' đ') if pricekmN>0 else ''
  cur = fmt(pricekmN)+' đ' | fmt(priceN)+' đ' | raw price
"""

from __future__ import annotations

import glob
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "live-mirror", "pages")
UPLOADS = os.path.join(ROOT, "public", "uploaded")
LIVE = "https://xanhvina.com"

MISSING = [
    "canh-thuy-truc-3-nhanh-40cm.html",
    "cay-gia-huyet-du-trang-tri-khong-gian.html",
    "cay-ma-gia.html",
    "cay-ngu-gia-bi-gia-cao-cap.html",
    "cay-phu-quy-gia-trang-tri.html",
    "chau-cay-cam-thach-gia-de-ban.html",
    "chau-cay-gia-de-ban-kim-ngan-luong.html",
    "chau-hoa-gia-de-ban.html",
    "cum-la-tao-16-nhanh.html",
    "hoa-sen-trang-tri-tuong-bac.html",
]


def sql(query: str) -> list[list[str]]:
    out = subprocess.run(
        ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4", "xanhvina",
         "-N", "-B", "-e", query],
        capture_output=True, text=True,
    )
    if out.returncode != 0:
        raise SystemExit(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines() if line]


def thumb_of(path: str) -> str:
    """Same rule as PagesController::thumbUrl()."""
    src = path.replace("//", "/")
    pos = src.rfind("/")
    d, base = (src[:pos], src[pos + 1:]) if pos >= 0 else ("", src)
    dot = base.rfind(".")
    ext = base[dot + 1:] if dot >= 0 else ""
    stem = base[:dot] if dot >= 0 else base
    return "/temp/" + d.replace("/", "-") + "_" + stem + "_cr_384x384." + ext


def find_original(thumb: str) -> str | None:
    if not thumb.startswith("/temp/") or "_cr_384x384." not in thumb:
        return None
    tail = thumb[len("/temp/"):]
    dirstem, ext = tail.rsplit("_cr_384x384.", 1)
    # candidate originals: any uploaded file whose thumb equals this thumb
    for f in glob.glob(os.path.join(UPLOADS, "**", "*." + ext), recursive=True):
        rel = "/" + os.path.relpath(f, os.path.join(ROOT, "public")).replace(os.sep, "/")
        if thumb_of(rel) == thumb:
            return rel
    return None


def fetch(url: str) -> str | None:
    r = subprocess.run(
        ["curl", "-sk", "--max-time", "45", "-w", "\n%{http_code}", url],
        capture_output=True,
    )
    text = r.stdout.decode("utf-8", errors="replace")
    body, _, code = text.rpartition("\n")
    return body if code.strip() == "200" else None


def download(remote_path: str) -> bool:
    """Fetch https://xanhvina.com{remote_path} into public{remote_path}."""
    dest = os.path.join(ROOT, "public" + remote_path)
    if os.path.exists(dest) and os.path.getsize(dest) > 0:
        return True
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    import urllib.parse
    url = LIVE + urllib.parse.quote(remote_path)
    r = subprocess.run(["curl", "-s", "--max-time", "60", "-o", dest, "-w", "%{http_code}", url],
                       capture_output=True, text=True)
    ok = r.stdout.strip() == "200" and os.path.getsize(dest) > 0
    if not ok and os.path.exists(dest):
        os.remove(dest)
    return ok


def image_from_detail(detail: str, thumb: str) -> str | None:
    import urllib.parse
    seen: list[str] = []
    for m in re.finditer(r"[\"' ](/uploaded/[^\"' ]+)", detail):
        p = urllib.parse.unquote(m.group(1))
        if p.startswith("/uploaded/logo/") or p.startswith("/uploaded/ico/"):
            continue
        if p not in seen:
            seen.append(p)
    for p in seen:
        if thumb_of(p) == thumb:
            return p
    # card image may differ from the detail gallery's first image (e.g. " (1)"
    # variant): rebuild it from the thumb using the detail's real directory
    if thumb.startswith("/temp/") and "_cr_384x384." in thumb:
        dirstem, ext = thumb[len("/temp/"):].rsplit("_cr_384x384.", 1)
        for p in seen:
            d = p.rsplit("/", 1)[0]
            fd = d.replace("/", "-")
            if dirstem.startswith(fd + "_"):
                cand = d + "/" + dirstem[len(fd) + 1:] + "." + ext
                if thumb_of(cand) == thumb:
                    return cand
    return None


def main() -> int:
    cards = json.load(open("/tmp/missing_cards.json", encoding="utf-8"))
    cat_url = {}
    for cid, url in sql("SELECT id_category, url FROM category"):
        cat_url[url if url.startswith("/") else "/" + url] = int(cid)

    rows = []
    for slug in MISSING:
        c = cards.get(slug)
        if not c:
            print("NO CARD", slug)
            return 1
        href = c["href"]
        catpart, url = href[1:].split("/", 1)
        cid = cat_url["/" + catpart + "/"]

        old, cur = c["old"] or "", c["cur"] or ""
        price = pricekm = None
        if old.endswith(" đ"):
            num = old[:-2].replace(",", "").strip()
            price = num if num.isdigit() else ""
            pricekm = cur[:-2].replace(",", "").strip() if cur.endswith(" đ") else "0"
        elif old.strip() == "đ":  # '> đ <span' -> price empty, sale price present
            price = ""
            pricekm = cur[:-2].replace(",", "").strip() if cur.endswith(" đ") else "0"
        elif cur.endswith(" đ"):
            price = cur[:-2].replace(",", "").strip()
            pricekm = "0"
        elif cur.strip() in ("",):
            price, pricekm = "", "0"
        else:  # contact-price text
            price, pricekm = cur, "0"
        if not pricekm.isdigit():
            pricekm = "0"
        km = "0"
        if price.isdigit() and pricekm.isdigit() and int(price) > 0 and int(pricekm) > 0:
            km = str(int((int(price) - int(pricekm)) / int(price) * 100))

        image = find_original(c["thumb"])

        # detail page: save mirror + grab meta + original image path
        mirror = os.path.join(PAGES, f"{catpart}_{url}.html")
        title = desc = kw = None
        detail = fetch(LIVE + href)
        if detail is None:
            print("DETAIL 404", href)
            return 1
        if not os.path.exists(mirror) or open(mirror, encoding="utf-8", errors="replace").read() != detail:
            with open(mirror, "w", encoding="utf-8") as fh:
                fh.write(detail)
        m = re.search(r"<title>(.*?)</title>", detail, re.S)
        title = m.group(1).strip() if m else None
        m = re.search(r'<meta name="description" content="(.*?)"', detail, re.S)
        desc = m.group(1) if m else None
        m = re.search(r'<meta name="keywords" content="(.*?)"', detail, re.S)
        kw = m.group(1) if m else None

        if image is None:
            image = image_from_detail(detail, c["thumb"])
        if image is None or thumb_of(image) != c["thumb"]:
            print("IMAGE RESOLVE FAIL", slug, "image=", image, "thumb=", c["thumb"])
            return 1

        # make sure thumb + original exist locally (download from live)
        if not download(c["thumb"]):
            print("THUMB DOWNLOAD FAIL", c["thumb"])
            return 1
        if not download(image):
            # the original may be gone on live too (only the thumb survives);
            # parity then means referencing the same path live references
            print("WARN original404 (kept path):", image)

        rows.append(dict(
            slug=slug, cid=cid, url=url, name=c["alt"], intro=c["intro"] or "",
            price=price, pricekm=pricekm, km=km, image=image, thumb=c["thumb"],
            title=title, desc=desc, kw=kw,
        ))
        print(f"{slug}\n  cid={cid} price={price!r} pricekm={pricekm!r} km={km} image={image}")

    if "--dry-run" in sys.argv:
        print("--dry-run: no inserts")
        return 0

    def esc(s):
        if s is None:
            return "NULL"
        return "'" + s.replace("\\", "\\\\").replace("'", "''") + "'"

    for r in rows:
        q = (
            "INSERT INTO product (id_category, name, image, price, km, pricekm, "
            "intro, ngay_dang, active, thu_tu, hit, status, groupcat, title, "
            "keywords, description, url, icon) VALUES (%d, %s, %s, %s, %s, %s, "
            "%s, 1719792000, 1, 0, 0, 1, NULL, %s, %s, %s, %s, 'none');"
            % (r["cid"], esc(r["name"]), esc(r["image"]), esc(r["price"]), r["km"],
               esc(r["pricekm"]), esc(r["intro"]), esc(r["title"]), esc(r["kw"]),
               esc(r["desc"]), esc(r["url"]))
        )
        subprocess.run(
            ["mysql", "-uroot", "-proot", "--default-character-set=utf8mb4",
             "xanhvina", "-e", q],
            check=True, capture_output=True,
        )
        print("inserted", r["slug"])
    print("done:", len(rows))
    return 0


if __name__ == "__main__":
    sys.exit(main())
