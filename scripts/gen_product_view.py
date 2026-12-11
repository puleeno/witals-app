#!/usr/bin/env python3
"""Sinh resources/views/product/show.stempler.php từ byte mirror (/tmp/detail_ref.html).

Mỗi span biến đổi được thay bằng expr Stempler; phần còn lại giữ nguyên byte.
"""
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
ref = Path('/tmp/detail_ref.html').read_bytes()
PRE = b'<div class="content" style="background:#FFF">\n\n'
assert ref[:len(PRE)] == PRE, ref[:60]
v = ref[len(PRE):]

# (mô tả, mảng (old, new)) — old phải xuất hiện ĐÚNG 1 lần
ops = []


def op(desc, old, new, start=0):
    i = v.find(old, start)
    assert i >= 0, f'NOT FOUND: {desc}: {old[:80]!r}'
    assert v.find(old, i + 1) < 0 or desc.endswith('*'), f'NOT UNIQUE: {desc}'
    ops.append((desc, i, i + len(old), new))


# ---- crumb path ----
crumb_a = "<a href=\"/\">Trang chủ</a> <i class=\"fa fa-angle-right\"></i> ".encode()
i = v.find(crumb_a)
assert i >= 0
j = v.find(b'</div>', i + len(crumb_a))
ops.append(('crumb', i + len(crumb_a), j, b'{!! $crumbPath !!}'))

# ---- ld+json block ----
a = v.find(b'<script type="application/ld+json">')
b_ = v.find(b'</script>', a) + len(b'</script>')
ops.append(('ldjson', a, b_, b'{!! $ldJson !!}'))

# ---- gallery top slides ----
g1 = v.find(b'<div class="swiper-container gallery-top">')
w1 = v.find(b'<div class="swiper-wrapper">', g1) + len(b'<div class="swiper-wrapper">')
e1 = v.find(b'\n                    </div>', w1)
ops.append(('galleryTop', w1, e1, b'{!! $galleryTopHtml !!}'))

# ---- gallery thumbs slides ----
g2 = v.find(b'<div class="swiper-container gallery-thumbs-pro">')
w2 = v.find(b'<div class="swiper-wrapper">', g2) + len(b'<div class="swiper-wrapper">')
e2 = v.find(b'\n                    </div>', w2)
ops.append(('galleryThumbs', w2, e2, b'{!! $galleryThumbsHtml !!}'))

# ---- name ----
s = v.find(b'<strong>', v.find(b'font-size: 24px'))
e = v.find(b'</strong>', s) + len(b'</strong>')
ops.append(('name', s, e, b'<strong>{{ $name }}</strong>'))

# ---- sku ----
s = v.find(b'SKU: <b>') + len(b'SKU: <b>')
e = v.find(b'</b>', s)
ops.append(('sku', s, e, b'{{ $sku }}'))

# ---- price ----
s = v.find(b'id="pricekm">') + len(b'id="pricekm">')
e = v.find(b'</div>', s)
ops.append(('price', s, e, b'{{ $priceText }}'))

# ---- size chips (trong div.product-ver size) ----
s = v.find(b'<div class="product-ver size">') + len(b'<div class="product-ver size">')
e = v.find(b'</div>', s)  # đóng size div — chips không chứa </div>?? CÓ (chip div) → tìm theo pattern đóng đặc trưng
# size div đóng = '\n                </div>' sau chip cuối / ngay sau (empty case)
e = v.find(b'\n                </div>', s)
ops.append(('chips', s, e, b'{!! $chipsHtml !!}'))

# ---- accessory (sau size div, trước c20) ----
size_close = e + len(b'\n                </div>')
c20 = v.find(b'\n                <div class="c20"></div>', size_close)
ops.append(('accessory', size_close, c20, b'{!! $accessoryHtml !!}'))

# ---- idcat ----
k = v.find(b'idcat=') + len(b'idcat=')
e2 = v.find(b'&', k)
ops.append(('idcat', k, e2, b'{{ $idcat }}'))

# ---- intro_html ----
k = v.find(b'<div class="c20"></div>', v.find(b'logo/logo.png')) + len(b'<div class="c20"></div>')
# sau guarantee: c20 rồi \n+16sp rồi intro
assert v[k:k+1] == b'\n'
k2 = k + 1 + 16  # \n + 16 spaces
end_pat = b'\n                <div class="c10"></div>\n            </div>'
e2 = v.find(end_pat, k2)
assert e2 > 0
ops.append(('intro', k2, e2, b'{!! $introHtml !!}'))

# ---- content ----
k = v.find(b'<div class="text0h" style="text-align: justify">') + len(b'<div class="text0h" style="text-align: justify">')
k2 = k + 1 + 28  # \n + 28 spaces
e2 = v.find(b'\n                        </div>', k2)
ops.append(('content', k2, e2, b'{!! $contentHtml !!}'))

# ---- related cards ----
fc = v.find(b'                    <div class="cell-1-4 tab-cell-1-2">\n                        <div class="producthome-item">')
ec = v.find(b'                    <div class="cell-1-4 tab-cell-1-2"></div>', fc)
flex = v.rfind(b'<div class="flex-container">', 0, fc) + len(b'<div class="flex-container">')
assert flex <= fc
# slot: từ sau flex-open đến trước empty-cell (kèm \n cuối cho relatedHtml)
ops.append(('related', flex, ec, b'{!! $relatedHtml !!}'))

# ---- tag bị Stempler chuẩn hoá khi compile => dựng raw trong controller ----
# qty input
q = b'<input type="text" id="qty" name="qty" value="1" />'
i = v.find(q)
assert i >= 0, 'qty'
ops.append(('qty', i, i + len(q), b'{!! $qtyInputHtml !!}'))

# voucher input (multi-line)
i = v.find(b'<input\n                    type="text"\n                    name="voucher"')
assert i >= 0, 'voucher input'
j = v.find(b'/>', i) + 2
ops.append(('voucherInput', i, j, b'{!! $voucherInputHtml !!}'))

# voucher_value span (multi-line)
i = v.find(b'<span\n                    class="voucher_value"')
assert i >= 0, 'voucher span'
j = v.find(b'></span>', i) + len(b'></span>')
ops.append(('voucherSpan', i, j, b'{!! $voucherSpanHtml !!}'))

# buttons flex-container (multi-line open + </a\n> close)
i = v.find(b'<div\n                    class="flex-container"')
assert i >= 0 and v.find(b'style="justify-content: flex-start', i) > 0, 'buttons open'
j = v.find(b'</div>', v.find('Thêm vào giỏ hàng</a'.encode(), i))
assert j > i, 'buttons close'
j += len(b'</div>')
ops.append(('buttons', i, j, b'{!! $buttonsHtml !!}'))

# logo img (space before /> )
q = b'<img src="/uploaded/logo/logo.png" alt="" width="40px" />'
i = v.find(q)
assert i >= 0, 'logo img'
ops.append(('logoImg', i, i + len(q), b'{!! $logoImgHtml !!}'))

# hidden link_to_cart (expr trong attr + /> )
i = v.find(b'<input type="hidden" id="link_to_cart"')
assert i >= 0, 'cart hidden'
j = v.find(b'/>', i) + 2
ops.append(('cartHidden', i, j, b'{!! $cartHiddenHtml !!}'))

# toàn bộ comment footer => 1 expr (Stempler lỗi parse khi có expr trong comment)
cstart = v.find(b'<!--\n<div style="background: #1c4d99;">')
assert cstart >= 0, 'footer comment'
cend = v.find(b'-->', cstart) + 3
ops.append(('footerComment', cstart, cend, b'{!! $footerCommentHtml !!}'))

# ===== áp dụng (sắp xếp giảm dần để offset ổn định) =====
ops.sort(key=lambda t: t[1], reverse=True)
out = v
for desc, s, e, new in ops:
    out = out[:s] + new + out[e:]

# ===== kiểm tra va chạm Stempler trong phần static =====
for pat in (b'{{', b'{!!', b'@extends', b'@section', b'@if', b'@foreach', b'@php'):
    # các expr mình vừa chèn thì bỏ qua — kiểm tra riêng phần còn lại
    pass
# phần static = out cắt bỏ các expr vừa chèn → scan lại toàn bộ: expr của mình đều là token đã biết
known = [new for *_, new in ops]
tmp = out
for k2 in known:
    tmp = tmp.replace(k2, b'')
for pat in (b'{{', b'{!!', b'@'):
    idx = tmp.find(pat)
    while idx >= 0:
        # '@' chỉ nguy hiểm khi là directive: @word
        if pat == b'@':
            nxt = tmp[idx+1:idx+2]
            if not (nxt.isalpha() or nxt == b'_'):
                idx = tmp.find(pat, idx + 1)
                continue
        raise SystemExit(f'COLLISION {pat!r} at static offset {idx}: {tmp[max(0,idx-60):idx+60]!r}')

(ROOT / 'resources/views/product/show.stempler.php').write_bytes(out)
print(f'wrote view: {len(out)} bytes, {len(ops)} slots')
