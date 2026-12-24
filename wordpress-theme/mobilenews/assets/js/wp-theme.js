(function () {
  'use strict';

  var root = document.documentElement;

  /* ── Dark Mode ─────────────────────────────────────────────── */
  function setDark(isDark, persist) {
    root.classList.toggle('dark', isDark);
    root.classList.toggle('light', !isDark);
    root.style.colorScheme = isDark ? 'dark' : 'light';
    if (persist) {
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
    }
    var desktopBtn = document.getElementById('theme-toggle');
    var mobileBtn = document.getElementById('theme-toggle-mobile');
    var drawerBtn = document.getElementById('drawer-theme-toggle');
    if (desktopBtn) desktopBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    if (mobileBtn) mobileBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    if (drawerBtn) drawerBtn.setAttribute('aria-checked', isDark ? 'true' : 'false');
  }

  function toggleDark() {
    setDark(!root.classList.contains('dark'), true);
  }

  document.addEventListener('DOMContentLoaded', function () {
    setDark(root.classList.contains('dark'), false);

    ['theme-toggle', 'theme-toggle-mobile', 'drawer-theme-toggle'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) el.addEventListener('click', toggleDark);
    });

    /* ── Mobile Drawer ───────────────────────────────────────── */
    var drawer = document.getElementById('mobile-menu-container');
    var overlay = document.getElementById('mobile-menu-overlay');
    var openBtn = document.getElementById('mobile-menu-toggle');
    var closeBtn = document.getElementById('mobile-menu-close');

    function setDrawer(open) {
      if (!drawer || !overlay) return;
      drawer.classList.toggle('is-open', open);
      overlay.classList.toggle('is-open', open);
      if (open) drawer.removeAttribute('inert');
      else drawer.setAttribute('inert', '');
      if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
    }

    if (openBtn) openBtn.addEventListener('click', function () { setDrawer(true); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setDrawer(false); });
    if (overlay) overlay.addEventListener('click', function () { setDrawer(false); });

    /* ── Search Overlay ──────────────────────────────────────── */
    var searchOverlay = document.getElementById('search-overlay');
    var searchClose = document.getElementById('search-overlay-close');
    var searchInput = document.getElementById('search-overlay-input');

    function setSearch(open) {
      if (!searchOverlay) return;
      searchOverlay.classList.toggle('is-open', open);
      searchOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
      document.body.style.overflow = open ? 'hidden' : '';
      if (open && searchInput) {
        setTimeout(function () { searchInput.focus(); }, 60);
      }
    }

    document.querySelectorAll('.mobilenews-search-trigger').forEach(function (btn) {
      btn.addEventListener('click', function () { setSearch(true); });
    });
    if (searchClose) searchClose.addEventListener('click', function () { setSearch(false); });
    if (searchOverlay) {
      searchOverlay.addEventListener('click', function (e) {
        if (e.target === searchOverlay) setSearch(false);
      });
    }

    /* ── Reading Progress Bar & Scroll-To-Top ────────────────── */
    var progressBar = document.getElementById('reading-progress-bar');
    var topBtn = document.getElementById('scroll-to-top');

    function onScroll() {
      var scrollTop = window.scrollY || document.documentElement.scrollTop;
      var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      if (progressBar && docHeight > 0) {
        var pct = Math.min(100, Math.max(0, (scrollTop / docHeight) * 100));
        progressBar.style.width = pct.toFixed(1) + '%';
      }
      if (topBtn) {
        topBtn.classList.toggle('is-visible', scrollTop > 420);
      }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (topBtn) {
      topBtn.addEventListener('click', function (e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }

    /* ── Copy Link Buttons ───────────────────────────────────── */
    document.querySelectorAll('[data-copy-link]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var url = btn.getAttribute('data-copy-link') || window.location.href;
        var label = btn.querySelector('[data-copy-label]');
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(function () {
            if (label) {
              var orig = label.textContent;
              label.textContent = 'Tersalin';
              setTimeout(function () { label.textContent = orig; }, 1800);
            }
          }).catch(function () {});
        }
      });
    });

    /* ── Single Article Reader Controls (Size + Focus Mode) ─── */
    var readerBody = document.getElementById('mn-article-body');
    var focusBtn = document.getElementById('mn-focus-toggle');
    var exitFocusBtn = document.getElementById('mn-exit-focus');
    var sizeButtons = document.querySelectorAll('[data-font-size]');
    var READER_KEY = 'mobilenews_wp_reader_v1';
    var sizeClasses = { sm: 'mn-size-sm', md: 'mn-size-md', lg: 'mn-size-lg' };

    function applySize(size) {
      if (!readerBody || !sizeClasses[size]) return;
      readerBody.classList.remove('mn-size-sm', 'mn-size-md', 'mn-size-lg');
      readerBody.classList.add(sizeClasses[size]);
      sizeButtons.forEach(function (b) {
        var active = b.getAttribute('data-font-size') === size;
        b.classList.toggle('bg-primary', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('border-primary', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      try { localStorage.setItem(READER_KEY, JSON.stringify({ size: size })); } catch (e) {}
    }

    function setFocus(on) {
      if (on) root.setAttribute('data-focus-mode', 'true');
      else root.removeAttribute('data-focus-mode');
      if (focusBtn) {
        focusBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        focusBtn.classList.toggle('bg-primary', on);
        focusBtn.classList.toggle('text-white', on);
        focusBtn.classList.toggle('border-primary', on);
      }
      if (exitFocusBtn) exitFocusBtn.hidden = !on;
    }

    if (readerBody) {
      var savedSize = 'md';
      try {
        var parsed = JSON.parse(localStorage.getItem(READER_KEY) || '{}');
        if (parsed && sizeClasses[parsed.size]) savedSize = parsed.size;
      } catch (e) {}
      applySize(savedSize);

      sizeButtons.forEach(function (b) {
        b.addEventListener('click', function () {
          applySize(b.getAttribute('data-font-size'));
        });
      });
    }
    if (focusBtn) {
      focusBtn.addEventListener('click', function () {
        setFocus(root.getAttribute('data-focus-mode') !== 'true');
      });
    }
    if (exitFocusBtn) {
      exitFocusBtn.addEventListener('click', function () { setFocus(false); });
    }

    /* ── Local Bookmark Button ───────────────────────────────── */
    var saveBtn = document.getElementById('mn-save-article-btn');
    var SAVED_KEY = 'mobilenews_wp_saved_v1';
    function getSaved() {
      try {
        var arr = JSON.parse(localStorage.getItem(SAVED_KEY) || '[]');
        return Array.isArray(arr) ? arr : [];
      } catch (e) { return []; }
    }
    if (saveBtn) {
      var pid = String(saveBtn.getAttribute('data-post-id') || '');
      var saveIcon = document.getElementById('mn-save-article-icon');
      var saveLabel = document.getElementById('mn-save-article-label');
      function paintSaved(saved) {
        saveBtn.setAttribute('aria-pressed', saved ? 'true' : 'false');
        saveBtn.classList.toggle('bg-primary', saved);
        saveBtn.classList.toggle('text-white', saved);
        saveBtn.classList.toggle('border-primary', saved);
        if (saveIcon) saveIcon.textContent = saved ? 'bookmark_added' : 'bookmark_add';
        if (saveLabel) saveLabel.textContent = saved ? 'Tersimpan' : 'Simpan';
      }
      paintSaved(getSaved().indexOf(pid) !== -1);
      saveBtn.addEventListener('click', function () {
        var list = getSaved();
        var idx = list.indexOf(pid);
        if (idx === -1) list.unshift(pid);
        else list.splice(idx, 1);
        try { localStorage.setItem(SAVED_KEY, JSON.stringify(list)); } catch (e) {}
        paintSaved(idx === -1);
      });
    }

    /* ── Cookie Consent Banner ───────────────────────────────── */
    var consentBanner = document.getElementById('mn-consent-banner');
    var CONSENT_KEY = 'mobilenews_wp_consent_v1';
    if (consentBanner) {
      var hasChoice = false;
      try { hasChoice = !!localStorage.getItem(CONSENT_KEY); } catch (e) {}
      if (!hasChoice) {
        consentBanner.classList.add('is-visible');
      }
      function saveConsent(val) {
        try {
          localStorage.setItem(CONSENT_KEY, JSON.stringify({
            essential: true,
            analytics: !!val.analytics,
            marketing: !!val.marketing,
            updatedAt: new Date().toISOString()
          }));
        } catch (e) {}
        consentBanner.classList.remove('is-visible');
      }
      var acceptAll = document.getElementById('mn-consent-accept');
      var rejectOpt = document.getElementById('mn-consent-reject');
      if (acceptAll) acceptAll.addEventListener('click', function () { saveConsent({ analytics: true, marketing: true }); });
      if (rejectOpt) rejectOpt.addEventListener('click', function () { saveConsent({ analytics: false, marketing: false }); });
      document.querySelectorAll('[data-mobilenews-consent-open]').forEach(function (btn) {
        btn.addEventListener('click', function () { consentBanner.classList.add('is-visible'); });
      });
    }

    /* ── Escape key closes active modal/drawer/focus ─────────── */
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      if (root.getAttribute('data-focus-mode') === 'true') setFocus(false);
      if (searchOverlay && searchOverlay.classList.contains('is-open')) setSearch(false);
      if (drawer && drawer.classList.contains('is-open')) setDrawer(false);
    });
  });
})();
