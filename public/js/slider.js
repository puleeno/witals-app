/* =============================================================================
 * Slider frontend runtime — port của slider-builder FrontendPreview.tsx
 * (SolidJS reactivity → vanilla JS state machine).
 *
 * HTML sinh server-side bởi SliderRenderer.php (initial activeIndex = 0);
 * file này lo: autoplay, role classes, track transform, magazine reorder,
 * disintegrate shards, dots/thumbs/tabs/bento nav, keyboard, swipe, pause.
 * ========================================================================== */
(function () {
  'use strict';

  var ROLE_CLASSES = ['is-active', 'is-leaving', 'is-prev', 'is-next', 'is-next-2'];

  /* Geometry của 15 shard (3x5) — công thức y hệt DISINTEGRATE_SHARDS trong TSX. */
  var SHARDS = (function () {
    var out = [];
    for (var row = 0; row < 3; row += 1) {
      for (var col = 0; col < 5; col += 1) {
        var nx = col - 2;
        var ny = row - 1;
        var dxPct =
          nx * 92 +
          (nx === 0
            ? row % 2 === 0
              ? -38
              : 38
            : (col * 3 + row) % 2 === 0
              ? 24
              : -20);
        var dyPct =
          ny * 114 +
          (ny === 0
            ? col % 2 === 0
              ? -44
              : 44
            : (col + row * 2) % 2 === 0
              ? 26
              : -22);
        var rotDeg = nx * 16 + ny * 11 + ((col + row) % 2 === 0 ? 15 : -15);
        var dist = Math.sqrt(nx * nx + ny * ny);
        var delayMs = Math.round(dist * 42 + ((col + row) % 3) * 18);
        out.push({
          col: col,
          row: row,
          dx: dxPct + '%',
          dy: dyPct + '%',
          rot: rotDeg + 'deg',
          delay: delayMs + 'ms',
        });
      }
    }
    return out;
  })();

  function pad2(n) {
    return String(n).padStart(2, '0');
  }

  function FpSlider(shell) {
    this.shell = shell;
    this.section = shell.querySelector('.fp-carousel');
    if (!this.section) {
      return;
    }

    var cfg = {};
    try {
      cfg = JSON.parse(this.section.getAttribute('data-fp-config') || '{}');
    } catch (e) {
      cfg = {};
    }
    this.cfg = cfg;
    this.layout = cfg.layout || 'hero';
    this.transition = cfg.transition || 'parallax';
    this.durationMs = cfg.durationMs || 650;
    this.loop = cfg.loop !== false;
    this.paused = false;
    this.timer = null;
    this.leavingIdx = null;
    this.leaveTimer = undefined;
    this.pointerX = null;
    this.pointerY = null;

    // Slide elements theo layout (y hệt nhánh render trong TSX).
    if (this.layout === 'magazine-grid') {
      this.mode = 'magazine';
      this.slideEls = shell.querySelectorAll('.fp-mag-tile');
    } else if (this.layout === 'carousel' || this.layout === 'cards-2' || this.layout === 'cards-3') {
      this.mode = 'track';
      this.slideEls = shell.querySelectorAll('.fp-carousel-card');
      this.track = shell.querySelector('.fp-track-carousel');
    } else {
      this.mode = 'stack';
      this.slideEls = shell.querySelectorAll('.fp-slide');
    }

    this.total = this.slideEls.length;
    if (this.total === 0) {
      return;
    }

    this.cur = 0;
    for (var i = 0; i < this.total; i += 1) {
      if (this.slideEls[i].classList.contains('is-active')) {
        this.cur = i;
        break;
      }
    }

    this.cacheNav();
    this.bind();
    this.startTimer();
  }

  FpSlider.prototype.cacheNav = function () {
    this.dots = this.shell.querySelectorAll('.fp-dot');
    this.thumbs = this.shell.querySelectorAll('.fp-thumb-btn');
    this.tabs = this.shell.querySelectorAll('.fp-tabbar-btn');
    this.bentoItems = this.shell.querySelectorAll('.fp-bento-item');
    this.counter = this.shell.querySelector('.fp-counter');
    this.arrowPrev = this.shell.querySelector('.fp-arrow-prev');
    this.arrowNext = this.shell.querySelector('.fp-arrow-next');
    this.progressFill = this.section.querySelector('.fp-progress-fill');
    this.magGrid = this.shell.querySelector('.fp-magazine-grid');
  };

  /* ------------------------------------------------------------------ state */

  FpSlider.prototype.goTo = function (index) {
    if (this.total === 0) {
      return;
    }
    var target;
    if (this.loop) {
      target = ((index % this.total) + this.total) % this.total;
    } else {
      target = Math.max(0, Math.min(index, this.total - 1));
    }
    this.setIndex(target);
  };

  FpSlider.prototype.goNext = function () {
    this.goTo(this.cur + 1);
  };

  FpSlider.prototype.goPrev = function () {
    this.goTo(this.cur - 1);
  };

  FpSlider.prototype.setIndex = function (index) {
    if (index === this.cur) {
      return;
    }
    var oldIdx = this.cur;
    this.cur = index;

    if (this.transition === 'disintegrate') {
      this.startLeaving(oldIdx);
    } else {
      this.clearLeaving();
    }

    this.apply();
    this.restartProgress();
  };

  FpSlider.prototype.apply = function () {
    var cur = this.cur;
    var total = this.total;
    var prevIdx = (cur - 1 + total) % total;
    var nextIdx = (cur + 1) % total;
    var next2Idx = (cur + 2) % total;
    var i;
    var el;

    if (this.mode === 'track') {
      for (i = 0; i < total; i += 1) {
        el = this.slideEls[i];
        el.classList.toggle('is-active', i === cur);
        el.setAttribute('aria-hidden', i === cur ? 'false' : 'true');
      }
      this.applyTrackTransform(cur, total);
    } else if (this.mode === 'magazine') {
      this.applyMagazine(cur, total);
    } else {
      for (i = 0; i < total; i += 1) {
        el = this.slideEls[i];
        var classes = {
          'is-active': i === cur,
          'is-leaving': this.transition === 'disintegrate' && this.leavingIdx === i && i !== cur,
          'is-prev': total > 1 && i === prevIdx && i !== cur,
          'is-next': total > 1 && i === nextIdx && i !== cur,
          'is-next-2': total > 2 && i === next2Idx && i !== cur && i !== prevIdx,
        };
        for (var c = 0; c < ROLE_CLASSES.length; c += 1) {
          el.classList.toggle(ROLE_CLASSES[c], classes[ROLE_CLASSES[c]]);
        }
        el.setAttribute('aria-hidden', i === cur ? 'false' : 'true');
      }
    }

    this.applyNav();
  };

  FpSlider.prototype.applyTrackTransform = function (cur, total) {
    if (!this.track) {
      return;
    }
    var idx = cur;
    if (this.layout === 'cards-2') {
      idx = Math.min(cur, Math.max(0, total - 2));
      this.track.style.transform = 'translate3d(calc(-' + idx + ' * (50% + 8px)), 0, 0)';
    } else if (this.layout === 'cards-3') {
      idx = Math.min(cur, Math.max(0, total - 3));
      this.track.style.transform = 'translate3d(calc(-' + idx + ' * (33.3333% + 5.333px)), 0, 0)';
    } else {
      this.track.style.transform = 'translate3d(calc(-' + idx + ' * (68% + 8px)), 0, 0)';
    }
  };

  /* Magazine: chỉ 3 tile visible (cur, +1, +2) theo đúng thứ tự DOM như Solid. */
  FpSlider.prototype.applyMagazine = function (cur, total) {
    if (!this.magGrid) {
      return;
    }
    var count = Math.min(3, total);
    var visible = [];
    var i;
    for (i = 0; i < count; i += 1) {
      visible.push((cur + i) % total);
    }

    for (i = 0; i < total; i += 1) {
      var tile = this.slideEls[i];
      var show = visible.indexOf(i) !== -1;
      tile.style.display = show ? '' : 'none';
      var isLead = i === visible[0];
      tile.classList.toggle('is-lead', isLead);
      tile.classList.toggle('is-active', isLead);
    }

    // Đưa 3 tile visible ra cuối grid theo thứ tự cur, +1, +2.
    for (i = 0; i < visible.length; i += 1) {
      this.magGrid.appendChild(this.slideEls[visible[i]]);
    }
  };

  FpSlider.prototype.applyNav = function () {
    var cur = this.cur;
    var i;
    var el;

    var navs = [this.dots, this.thumbs, this.tabs, this.bentoItems];
    for (var n = 0; n < navs.length; n += 1) {
      var list = navs[n];
      for (i = 0; i < list.length; i += 1) {
        el = list[i];
        var active = parseInt(el.getAttribute('data-idx'), 10) === cur;
        el.classList.toggle('is-active', active);
        if (el.hasAttribute('aria-selected')) {
          el.setAttribute('aria-selected', active ? 'true' : 'false');
        }
      }
    }

    if (this.counter) {
      this.counter.textContent = pad2(cur + 1) + ' / ' + pad2(this.total);
    }
    if (this.arrowPrev) {
      this.arrowPrev.disabled = !this.loop && cur === 0;
    }
    if (this.arrowNext) {
      this.arrowNext.disabled = !this.loop && cur === this.total - 1;
    }
  };

  /* ------------------------------------------------------------ progress bar */

  FpSlider.prototype.restartProgress = function () {
    if (!this.progressFill) {
      return;
    }
    var fill = this.progressFill;
    fill.style.animation = 'none';
    void fill.offsetHeight; // force reflow → animation chạy lại từ đầu
    fill.style.animation = '';
    fill.classList.toggle('is-paused', this.paused);
  };

  /* ------------------------------------------------------- disintegrate fx */

  FpSlider.prototype.startLeaving = function (oldIdx) {
    this.clearLeaving();
    var el = this.slideEls[oldIdx];
    if (!el) {
      return;
    }
    this.leavingIdx = oldIdx;
    el.classList.add('is-leaving');

    // Shard grid chỉ tạo khi slide có ảnh thật (giống Show condition trong TSX).
    var img = el.querySelector('.fp-media-img');
    if (img && img.getAttribute('src') && !img.getAttribute('data-fp-failed')) {
      el.appendChild(this.buildShards(img));
    }

    var self = this;
    this.leaveTimer = window.setTimeout(function () {
      if (self.leavingIdx === oldIdx) {
        self.clearLeaving();
        self.apply();
      }
      self.leaveTimer = undefined;
    }, Math.max(250, this.durationMs) + 280);
  };

  FpSlider.prototype.clearLeaving = function () {
    if (this.leaveTimer !== undefined) {
      window.clearTimeout(this.leaveTimer);
      this.leaveTimer = undefined;
    }
    if (this.leavingIdx === null) {
      return;
    }
    var el = this.slideEls[this.leavingIdx];
    if (el) {
      el.classList.remove('is-leaving');
      var grid = el.querySelector('.fp-shard-grid');
      if (grid) {
        el.removeChild(grid);
      }
    }
    this.leavingIdx = null;
  };

  FpSlider.prototype.buildShards = function (img) {
    var grid = document.createElement('div');
    grid.className = 'fp-shard-grid';
    grid.setAttribute('aria-hidden', 'true');
    var focal = img.style.objectPosition || 'center';

    for (var i = 0; i < SHARDS.length; i += 1) {
      var s = SHARDS[i];
      var tile = document.createElement('div');
      tile.className = 'fp-shard-tile';
      tile.style.setProperty('--col', String(s.col));
      tile.style.setProperty('--row', String(s.row));
      tile.style.setProperty('--dx', s.dx);
      tile.style.setProperty('--dy', s.dy);
      tile.style.setProperty('--rot', s.rot);
      tile.style.setProperty('--delay', s.delay);

      var shardImg = document.createElement('img');
      shardImg.className = 'fp-shard-img';
      shardImg.src = img.getAttribute('src');
      shardImg.alt = '';
      shardImg.width = 1600;
      shardImg.height = 900;
      shardImg.decoding = 'sync';
      shardImg.referrerPolicy = 'no-referrer';
      shardImg.style.objectPosition = focal;

      tile.appendChild(shardImg);
      grid.appendChild(tile);
    }
    return grid;
  };

  /* --------------------------------------------------------------- autoplay */

  FpSlider.prototype.startTimer = function () {
    if (!this.cfg.autoplay || this.total <= 1 || this.timer !== null) {
      return;
    }
    var interval = Math.max(1500, this.cfg.intervalMs || 5000);
    var self = this;
    this.timer = window.setInterval(function () {
      if (self.paused || self.total <= 1) {
        return;
      }
      if (!self.loop && self.cur >= self.total - 1) {
        return;
      }
      self.goTo(self.cur + 1);
    }, interval);
  };

  FpSlider.prototype.stopTimer = function () {
    if (this.timer !== null) {
      window.clearInterval(this.timer);
      this.timer = null;
    }
  };

  FpSlider.prototype.setPaused = function (paused) {
    if (this.paused === paused) {
      return;
    }
    this.paused = paused;
    if (this.progressFill) {
      this.progressFill.classList.toggle('is-paused', paused);
    }
    if (paused) {
      this.stopTimer();
    } else {
      this.startTimer();
    }
  };

  /* ------------------------------------------------------------------ events */

  FpSlider.prototype.bind = function () {
    var self = this;
    var section = this.section;

    // Keyboard
    section.addEventListener('keydown', function (event) {
      var isVertical = self.layout === 'vertical';
      if (event.key === 'ArrowRight' || (isVertical && event.key === 'ArrowDown')) {
        event.preventDefault();
        self.goNext();
      } else if (event.key === 'ArrowLeft' || (isVertical && event.key === 'ArrowUp')) {
        event.preventDefault();
        self.goPrev();
      } else if (event.key === 'Home') {
        event.preventDefault();
        self.goTo(0);
      } else if (event.key === 'End') {
        event.preventDefault();
        self.goTo(self.total - 1);
      }
    });

    // Swipe (pointer)
    section.addEventListener('pointerdown', function (event) {
      var target = event.target;
      if (target && target.closest && target.closest('a, button')) {
        return;
      }
      self.pointerX = event.clientX;
      self.pointerY = event.clientY;
    });

    section.addEventListener('pointerup', function (event) {
      if (self.pointerX === null || self.pointerY === null) {
        return;
      }
      var dx = event.clientX - self.pointerX;
      var dy = event.clientY - self.pointerY;
      self.pointerX = null;
      self.pointerY = null;

      if (self.layout === 'vertical') {
        if (Math.abs(dy) > 42 && Math.abs(dy) > Math.abs(dx) * 1.2) {
          if (dy < 0) {
            self.goNext();
          } else {
            self.goPrev();
          }
        }
        return;
      }

      if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy) * 1.2) {
        if (dx < 0) {
          self.goNext();
        } else {
          self.goPrev();
        }
      }
    });

    // Pause on hover / focus
    if (this.cfg.pauseOnHover !== false) {
      section.addEventListener('mouseenter', function () {
        self.setPaused(true);
      });
      section.addEventListener('mouseleave', function () {
        self.setPaused(false);
      });
    }
    section.addEventListener('focusin', function () {
      self.setPaused(true);
    });
    section.addEventListener('focusout', function () {
      self.setPaused(false);
    });

    // Arrows
    if (this.arrowPrev) {
      this.arrowPrev.addEventListener('click', function () {
        self.goPrev();
      });
    }
    if (this.arrowNext) {
      this.arrowNext.addEventListener('click', function () {
        self.goNext();
      });
    }

    // Dots / thumbs / tabs / bento rail
    this.shell.addEventListener('click', function (event) {
      var navBtn = event.target && event.target.closest
        ? event.target.closest('.fp-dot, .fp-thumb-btn, .fp-tabbar-btn, .fp-bento-item')
        : null;
      if (navBtn && navBtn.hasAttribute('data-idx')) {
        self.goTo(parseInt(navBtn.getAttribute('data-idx'), 10));
        return;
      }

      // Click vào slide (center-stage / stacked-deck / magazine / track card)
      var slideEl = event.target && event.target.closest
        ? event.target.closest('.fp-slide, .fp-carousel-card, .fp-mag-tile')
        : null;
      if (!slideEl || !slideEl.hasAttribute('data-idx')) {
        return;
      }
      var idx = parseInt(slideEl.getAttribute('data-idx'), 10);

      if (self.mode === 'magazine') {
        if (!slideEl.classList.contains('is-lead')) {
          self.goTo(idx);
        }
        return;
      }
      if (self.mode === 'track') {
        self.goTo(idx);
        return;
      }
      if (
        (self.layout === 'center-stage' || self.layout === 'stacked-deck') &&
        idx !== self.cur
      ) {
        self.goTo(idx);
      }
    });

    // CTA href="#" → preventDefault (y hệt onClick trong TSX)
    this.shell.addEventListener(
      'click',
      function (event) {
        var a = event.target && event.target.closest ? event.target.closest('a.fp-cta, a.fp-cta-secondary') : null;
        if (a && (a.getAttribute('href') || '').charAt(0) === '#') {
          event.preventDefault();
        }
      },
      true,
    );

    // Video play/pause toggle
    this.shell.addEventListener('click', function (event) {
      var btn = event.target && event.target.closest ? event.target.closest('.fp-video-btn') : null;
      if (!btn) {
        return;
      }
      var host = btn.closest('.fp-slide, .fp-carousel-card, .fp-mag-tile') || self.shell;
      var video = host.querySelector('video');
      if (!video) {
        return;
      }
      if (video.paused) {
        video.play();
        btn.textContent = 'Pause Video';
      } else {
        video.pause();
        btn.textContent = 'Play Video';
      }
    });

    // Image error → fallback (đổi img bằng .fp-media-fallback như Show fallback)
    this.shell.addEventListener(
      'error',
      function (event) {
        var img = event.target;
        if (!img || !img.classList || !img.classList.contains('fp-media-img')) {
          return;
        }
        img.setAttribute('data-fp-failed', '1');
        img.style.display = 'none';
        var frame = img.closest('.fp-media-frame');
        if (!frame || frame.querySelector('.fp-media-fallback')) {
          return;
        }
        var fb = document.createElement('div');
        fb.className = 'fp-media-fallback';
        var span = document.createElement('span');
        span.textContent = img.getAttribute('data-fp-fallback') || 'Image preview unavailable';
        fb.appendChild(span);
        frame.appendChild(fb);
      },
      true,
    );
  };

  /* -------------------------------------------------------------------- init */

  function initAll(root) {
    var shells = (root || document).querySelectorAll('.fp-shell');
    for (var i = 0; i < shells.length; i += 1) {
      if (!shells[i].hasAttribute('data-fp-init')) {
        shells[i].setAttribute('data-fp-init', '1');
        new FpSlider(shells[i]);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initAll();
    });
  } else {
    initAll();
  }
})();
