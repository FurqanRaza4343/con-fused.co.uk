/* Furqan Raza. Con-Fused theme script: nav, reveal, breaker board, skeletons, FAQ search, reviews loader, lightbox, cookie consent. No dependencies. */
(function () {
  'use strict';
  var doc = document, root = doc.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, c) { return (c || doc).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || doc).querySelectorAll(s)); };

  /* ---------- header shadow on scroll ---------- */
  var header = $('#site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- mobile nav ---------- */
  var toggle = $('.nav-toggle');
  function setNav(open) {
    root.classList.toggle('nav-open', open);
    if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  }
  if (toggle) {
    toggle.addEventListener('click', function () { setNav(!root.classList.contains('nav-open')); });
    $$('#primary-nav a').forEach(function (a) { a.addEventListener('click', function () { setNav(false); }); });
  }

  /* ---------- sub menus (touch + keyboard) ---------- */
  function closeMenus(except) {
    $$('.menu .has-children.open').forEach(function (li) {
      if (li === except) { return; }
      li.classList.remove('open');
      var b = $('.sub-toggle', li); if (b) { b.setAttribute('aria-expanded', 'false'); }
    });
  }
  $$('.sub-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var li = btn.parentNode, open = !li.classList.contains('open');
      closeMenus(li);
      li.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  doc.addEventListener('click', function (e) { if (!e.target.closest('.menu')) { closeMenus(); } });
  doc.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    closeMenus();
    if (root.classList.contains('nav-open')) { setNav(false); if (toggle) { toggle.focus(); } }
  });

  /* ---------- scroll reveal ---------- */
  var revealEls = $$('.reveal');
  if (revealEls.length) {
    if (reduce || !('IntersectionObserver' in window)) {
      revealEls.forEach(function (el) { el.classList.add('in'); });
    } else {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
      revealEls.forEach(function (el, i) { el.style.transitionDelay = (i % 3) * 80 + 'ms'; io.observe(el); });
    }
  }

  /* ---------- steps line ---------- */
  var steps = $('[data-steps]');
  if (steps) {
    if (reduce || !('IntersectionObserver' in window)) { steps.classList.add('go'); }
    else {
      var so = new IntersectionObserver(function (en) {
        if (en[0].isIntersecting) { steps.classList.add('go'); so.disconnect(); }
      }, { threshold: 0.4 });
      so.observe(steps);
    }
  }

  /* ---------- breaker board ---------- */
  var board = $('[data-board]');
  if (board) {
    var buttons = $$('.breaker', board), panels = $$('.detail-panel', board), allBtn = $('[data-all]', board);
    var lit = {};
    buttons.forEach(function (b) { if (b.getAttribute('aria-pressed') === 'true') { lit[b.dataset.b] = true; } });
    var setZone = function (k, on) {
      var z = $('[data-z="' + k + '"]'), w = $('[data-w="' + k + '"]'), b = $('[data-b="' + k + '"]', board);
      if (z) { z.classList.toggle('on', on); }
      if (w) { w.classList.toggle('on', on); }
      if (b) { b.setAttribute('aria-pressed', on ? 'true' : 'false'); }
      if (on) { lit[k] = true; } else { delete lit[k]; }
    };
    var showPanel = function (k) { panels.forEach(function (p) { p.hidden = p.dataset.p !== k; }); };
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.dataset.b, on = !lit[k];
        setZone(k, on);
        if (on) { showPanel(k); }
        syncAll();
      });
    });
    var syncAll = function () {
      if (!allBtn) { return; }
      var every = buttons.every(function (b) { return lit[b.dataset.b]; });
      allBtn.textContent = every ? 'Switch everything off' : 'Switch everything on';
      allBtn.setAttribute('aria-pressed', every ? 'true' : 'false');
    };
    if (allBtn) {
      allBtn.addEventListener('click', function () {
        var on = !buttons.every(function (b) { return lit[b.dataset.b]; });
        buttons.forEach(function (b, i) {
          var run = function () { setZone(b.dataset.b, on); };
          if (reduce) { run(); } else { setTimeout(run, i * 120); }
        });
        setTimeout(syncAll, reduce ? 0 : buttons.length * 120 + 20);
      });
    }
    syncAll();
  }

  /* ---------- jump to the form and focus the first field ---------- */
  $$('a[href$="#enquiry"],a[href$="#quote"]').forEach(function (a) {
    a.addEventListener('click', function () {
      var f = $('#enquiry-form input[name="cf_name"]');
      if (f) { setTimeout(function () { f.focus({ preventScroll: true }); }, reduce ? 0 : 500); }
    });
  });

  /* ---------- skeleton loading: shimmer behind images until they have loaded ---------- */
  (function () {
    var wraps = $$('.skel,.card-img,.proj-img,.ph-img,.detail-img,.wp-block-gallery figure.wp-block-image,.prose figure.wp-block-image');
    function done(w) { w.classList.add('is-loaded'); }
    wraps.forEach(function (w) {
      var img = $('img', w);
      if (!img) { return; }
      w.classList.add('skel');
      if (img.complete && img.naturalWidth) { done(w); return; }
      img.addEventListener('load', function () { done(w); }, { once: true });
      img.addEventListener('error', function () { done(w); }, { once: true });
    });
    /* safety net: never leave a placeholder spinning */
    setTimeout(function () { wraps.forEach(done); }, 12000);
  })();

  /* ---------- top progress bar while the next page loads ---------- */
  (function () {
    var prog = $('#progress'), bar = prog && prog.firstElementChild, timer = null, w = 0;
    if (!prog || !bar) { return; }
    function stop() { clearInterval(timer); prog.classList.remove('on'); bar.style.width = '0'; }
    function start() {
      if (reduce) { return; }
      clearInterval(timer); w = 12; prog.classList.add('on'); bar.style.width = w + '%';
      timer = setInterval(function () { w += (92 - w) * 0.09; bar.style.width = w + '%'; }, 180);
    }
    doc.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
      if ((a.target && a.target !== '_self') || a.hasAttribute('download')) { return; }
      var u; try { u = new URL(a.href, location.href); } catch (x) { return; }
      if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search)) { return; }
      start();
    });
    doc.addEventListener('submit', function (e) { if (!e.defaultPrevented) { start(); } });
    window.addEventListener('pageshow', stop);
  })();

  /* ---------- FAQ page: search + count ---------- */
  (function () {
    var box = $('[data-faq-search]');
    if (!box) { return; }
    var items = $$('details.faq'), groups = $$('.faq-group'), none = $('[data-faq-none]'), count = $('[data-faq-count]');
    var text = items.map(function (d) { return d.textContent.toLowerCase(); });
    box.addEventListener('input', function () {
      var words = box.value.toLowerCase().split(/\s+/).filter(Boolean), shown = 0;
      items.forEach(function (d, i) {
        var hit = words.every(function (w) { return text[i].indexOf(w) > -1; });
        d.hidden = !hit;
        if (hit) { shown++; }
        if (words.length && hit && shown <= 3) { d.open = true; } else if (!words.length) { d.open = false; }
      });
      groups.forEach(function (g) { g.hidden = !$('details.faq:not([hidden])', g); });
      if (none) { none.hidden = shown > 0; }
      if (count) { count.textContent = shown + (shown === 1 ? ' question' : ' questions'); }
    });
  })();

  /* reviews slider arrows */
  $$('[data-rv-prev],[data-rv-next]').forEach(function(b){b.addEventListener('click',function(){var f=$('[data-reviews]');if(f){f.scrollBy({left:(b.hasAttribute('data-rv-next')?1:-1)*Math.max(320,f.clientWidth*0.8),behavior:reduce?'auto':'smooth'});}});});
  /* ---------- customer reviews widget: loaded only when scrolled near ---------- */
  (function () {
    var rv = $('[data-reviews]');
    if (!rv) { return; }
    function slow() {
      if (rv.classList.contains('is-ready')) { return; }
      var sk = $('.reviews-skel', rv);
      if (sk) { sk.outerHTML = '<div class="reviews-slow"><p>The reviews are taking a while to load. <a href="' + rv.dataset.src + '" target="_blank" rel="noopener">Open them in a new tab</a>.</p></div>'; }
    }
    function frame() {
      var f = doc.createElement('iframe');
      f.className = 'lc_reviews_widget';
      f.src = rv.dataset.src;
      f.title = 'Customer reviews';
      f.setAttribute('frameborder', '0');
      f.setAttribute('scrolling', 'no');
      f.height = '420';
      f.style.minWidth = '100%'; f.style.width = '100%';
      f.addEventListener('load', function () { rv.classList.add('is-ready'); });
      rv.appendChild(f);
      setTimeout(slow, 15000);
    }
    function load() {
      if (rv.dataset.started) { return; }
      rv.dataset.started = '1';
      var src = rv.dataset.script;
      if (!src) { frame(); return; }
      /* the widget script resizes the frame, so it has to be listening before the frame loads */
      var s = doc.createElement('script');
      s.src = src; s.async = true;
      s.onload = s.onerror = frame;
      doc.body.appendChild(s);
    }
    if ('IntersectionObserver' in window) {
      var ro = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { ro.disconnect(); load(); } }, { rootMargin: '500px 0px' });
      ro.observe(rv);
    } else { load(); }
  })();

  /* ---------- gallery lightbox: full-size photo, arrows, keys, swipe ---------- */
  var gal = $('[data-lightbox]');
  if (gal && typeof HTMLDialogElement === 'function') {
    var icon = function (d) { return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + d + '</svg>'; };
    var dlg = doc.createElement('dialog');
    dlg.className = 'lightbox';
    dlg.setAttribute('aria-label', 'Photo viewer');
    dlg.innerHTML = '<div class="lb-stage"><div class="lb-skel" aria-hidden="true"></div><img class="lb-img" alt=""></div>' +
      '<button type="button" class="lb-btn lb-close" aria-label="Close">' + icon('<path d="M6 6l12 12M18 6L6 18"/>') + '</button>' +
      '<button type="button" class="lb-btn lb-prev" aria-label="Previous photo">' + icon('<path d="M5 12h14M13 6l6 6-6 6"/>') + '</button>' +
      '<button type="button" class="lb-btn lb-next" aria-label="Next photo">' + icon('<path d="M5 12h14M13 6l6 6-6 6"/>') + '</button>' +
      '<p class="lb-count" aria-live="polite"></p>';
    doc.body.appendChild(dlg);
    var stage = $('.lb-stage', dlg), big = $('.lb-img', dlg), count = $('.lb-count', dlg);
    var pics = $$('img', gal), cur = 0, opener = null;
    var fullSrc = function (img) {
      var best = img.currentSrc || img.src, bw = 0;
      (img.getAttribute('srcset') || '').split(',').forEach(function (c) {
        var p = c.trim().split(/\s+/), w = parseInt(p[1], 10) || 0;
        if (p[0] && w > bw) { bw = w; best = p[0]; }
      });
      return best;
    };
    var show = function (i) {
      cur = (i + pics.length) % pics.length;
      var img = pics[cur], src = fullSrc(img);
      big.classList.remove('ok'); stage.classList.remove('ready');
      big.onload = function () { big.classList.add('ok'); stage.classList.add('ready'); };
      big.onerror = big.onload;
      big.alt = img.alt || '';
      big.src = src;
      if (big.complete && big.naturalWidth) { big.onload(); }
      count.textContent = (cur + 1) + ' of ' + pics.length + (img.alt ? ' · ' + img.alt : '');
      [1, -1].forEach(function (d) { var n = new Image(); n.src = fullSrc(pics[(cur + d + pics.length) % pics.length]); });
    };
    var open = function (i, from) { opener = from; show(i); root.classList.add('lb-open'); dlg.showModal(); };
    dlg.addEventListener('close', function () { root.classList.remove('lb-open'); if (opener) { opener.focus({ preventScroll: true }); } });
    $('.lb-close', dlg).addEventListener('click', function () { dlg.close(); });
    $('.lb-prev', dlg).addEventListener('click', function () { show(cur - 1); });
    $('.lb-next', dlg).addEventListener('click', function () { show(cur + 1); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target === stage) { dlg.close(); } });
    dlg.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { show(cur + 1); } else if (e.key === 'ArrowLeft') { show(cur - 1); }
    });
    var x0 = null;
    dlg.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    dlg.addEventListener('touchend', function (e) {
      if (x0 === null) { return; }
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 50) { show(cur + (dx < 0 ? 1 : -1)); }
    });
    pics.forEach(function (img, i) {
      img.tabIndex = 0;
      img.setAttribute('role', 'button');
      img.setAttribute('aria-label', 'Open photo ' + (i + 1) + ' of ' + pics.length + (img.alt ? ': ' + img.alt : ''));
      img.addEventListener('click', function () { open(i, img); });
      img.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(i, img); } });
    });
  }

  /* ---------- cookie consent + analytics (only after "Accept all") ---------- */
  var KEY = 'cf_consent', banner = $('#cookie');
  function stored() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function store(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* private mode */ } }
  function addScript(src, attrs) {
    var s = doc.createElement('script'); s.async = true; s.src = src;
    for (var k in (attrs || {})) { s.setAttribute(k, attrs[k]); }
    doc.head.appendChild(s);
  }
  function loadAnalytics() {
    var c = window.cfConfig || {};
    if (!c.analytics || window.__cfAnalytics) { return; }
    window.__cfAnalytics = true;
    if (c.gtm) {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
      addScript('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(c.gtm));
    }
    if (c.pixel) {
      /* Facebook Pixel base code */
      (function (f, b, e, v, n, t, s) {
        if (f.fbq) { return; } n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
        if (!f._fbq) { f._fbq = n; } n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
        t = b.createElement(e); t.async = true; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
      })(window, doc, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
      window.fbq('init', c.pixel); window.fbq('track', 'PageView');
    }
    if (c.hotjar) {
      (function (h, o, t, j, a, r) {
        h.hj = h.hj || function () { (h.hj.q = h.hj.q || []).push(arguments); };
        h._hjSettings = { hjid: c.hotjar, hjsv: 6 };
        a = o.getElementsByTagName('head')[0]; r = o.createElement('script'); r.async = 1;
        r.src = t + h._hjSettings.hjid + j + h._hjSettings.hjsv; a.appendChild(r);
      })(window, doc, 'https://static.hotjar.com/c/hotjar-', '.js?sv=');
    }
  }
  function choose(v) { store(v); if (banner) { banner.hidden = true; } if (v === 'all') { loadAnalytics(); } }
  if (stored() === 'all') { loadAnalytics(); }
  if (banner && !stored()) { banner.hidden = false; }
  $$('[data-cookie]').forEach(function (b) { b.addEventListener('click', function () { choose(b.dataset.cookie); }); });
  $$('[data-cookie-open]').forEach(function (b) {
    b.addEventListener('click', function () { if (banner) { banner.hidden = false; var f = $('button', banner); if (f) { f.focus(); } } });
  });
})();
