(function () {
    var seedEl = document.getElementById('bsSeed');
    var slides = [];
    try { slides = JSON.parse(seedEl ? seedEl.textContent : '[]'); } catch (e) { slides = []; }
    if (!Array.isArray(slides)) slides = [];

    var box = document.getElementById('bsSlides');
    var cfg = document.getElementById('bsConfig');
    var uid = 0;

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function blank() {
        return {
            id: 'slide-' + (++uid) + '-' + Date.now(), kind: 'hero',
            imageUrl: '', alt: '', headline: '', description: '',
            ctaLabel: '', ctaHref: '', align: 'left', focalPoint: 'center',
            layerAnimation: 'rise', scrimStrength: 60
        };
    }

    function opt(v, sel) {
        return '<option value="' + v + '"' + (v === sel ? ' selected' : '') + '>' + v + '</option>';
    }

    function card(s, idx) {
        var el = document.createElement('div');
        el.className = 'bs-slide';
        el.style.cssText = 'border:1px solid #e5e7eb;border-radius:10px;padding:14px;margin-bottom:12px;background:#fafafa';
        el.innerHTML =
            '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">' +
                '<strong>Slide #' + (idx + 1) + '</strong>' +
                '<div>' +
                    '<button type="button" class="admin-btn bs-up">▲</button>' +
                    '<button type="button" class="admin-btn bs-down">▼</button>' +
                    '<button type="button" class="admin-btn admin-btn-danger bs-del">Xoá</button>' +
                '</div>' +
            '</div>' +
            '<div class="admin-form-row"><label class="admin-label">Ảnh (URL)</label>' +
                '<input class="admin-input bs-imageUrl" value="' + esc(s.imageUrl) + '" placeholder="/uploaded/... hoặc https://..." /></div>' +
            '<div class="admin-form-row"><label class="admin-label">Alt / Mô tả ảnh</label>' +
                '<input class="admin-input bs-alt" value="' + esc(s.alt) + '" /></div>' +
            '<div class="admin-form-row"><label class="admin-label">Tiêu đề (headline)</label>' +
                '<input class="admin-input bs-headline" value="' + esc(s.headline) + '" /></div>' +
            '<div class="admin-form-row"><label class="admin-label">Mô tả</label>' +
                '<textarea class="admin-input bs-description" rows="2">' + esc(s.description) + '</textarea></div>' +
            '<div class="admin-form-row"><label class="admin-label">Nhãn nút (CTA)</label>' +
                '<input class="admin-input bs-ctaLabel" value="' + esc(s.ctaLabel) + '" /></div>' +
            '<div class="admin-form-row"><label class="admin-label">Link (CTA href)</label>' +
                '<input class="admin-input bs-ctaHref" value="' + esc(s.ctaHref) + '" placeholder="/san-pham/..." /></div>' +
            '<div class="admin-form-row"><label class="admin-label">Căn lề</label>' +
                '<select class="admin-input bs-align">' + ['left','center','right'].map(function (v) { return opt(v, s.align); }).join('') + '</select></div>' +
            '<div class="admin-form-row"><label class="admin-label">Hiệu ứng lớp</label>' +
                '<select class="admin-input bs-layerAnimation">' + ['rise','slide-left','wipe','none'].map(function (v) { return opt(v, s.layerAnimation); }).join('') + '</select></div>' +
            '<div class="admin-form-row"><label class="admin-label">Độ tối nền (scrim 0-100)</label>' +
                '<input type="number" class="admin-input bs-scrimStrength" min="0" max="100" value="' + esc(s.scrimStrength) + '" /></div>';
        return el;
    }

    function read() {
        var out = [];
        box.querySelectorAll('.bs-slide').forEach(function (n) {
            out.push({
                id: 'slide-' + (++uid), kind: 'hero',
                imageUrl: n.querySelector('.bs-imageUrl').value,
                alt: n.querySelector('.bs-alt').value,
                headline: n.querySelector('.bs-headline').value,
                description: n.querySelector('.bs-description').value,
                ctaLabel: n.querySelector('.bs-ctaLabel').value,
                ctaHref: n.querySelector('.bs-ctaHref').value,
                align: n.querySelector('.bs-align').value,
                focalPoint: 'center',
                layerAnimation: n.querySelector('.bs-layerAnimation').value,
                scrimStrength: parseInt(n.querySelector('.bs-scrimStrength').value, 10) || 0
            });
        });
        return out;
    }

    function persist() { cfg.value = JSON.stringify({ slides: read() }); }

    function idxOf(node) {
        var p = node.closest('.bs-slide');
        return Array.prototype.indexOf.call(box.children, p);
    }

    function render() {
        box.innerHTML = '';
        slides.forEach(function (s, i) { box.appendChild(card(s, i)); });
        bind();
        persist();
    }

    function bind() {
        box.querySelectorAll('.bs-del').forEach(function (b) {
            b.onclick = function () { slides = read(); slides.splice(idxOf(b), 1); render(); };
        });
        box.querySelectorAll('.bs-up').forEach(function (b) {
            b.onclick = function () { slides = read(); var i = idxOf(b); if (i > 0) { var t = slides[i-1]; slides[i-1] = slides[i]; slides[i] = t; render(); } };
        });
        box.querySelectorAll('.bs-down').forEach(function (b) {
            b.onclick = function () { slides = read(); var i = idxOf(b); if (i < slides.length - 1) { var t = slides[i+1]; slides[i+1] = slides[i]; slides[i] = t; render(); } };
        });
        box.querySelectorAll('input,textarea,select').forEach(function (n) {
            n.addEventListener('input', persist);
            n.addEventListener('change', persist);
        });
    }

    document.getElementById('bsAdd').onclick = function () { slides = read(); slides.push(blank()); render(); };
    document.getElementById('bsForm').addEventListener('submit', function () {
        slides = read();
        cfg.value = JSON.stringify({ slides: slides });
    });

    render();
})();