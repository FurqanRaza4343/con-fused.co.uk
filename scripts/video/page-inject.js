// abdullah fayyaz
// Runs inside the page that is being filmed. Defines window.__vid: overlay for fades, caption pill, scroll + event helpers.
(function () {
  'use strict';
  var V = { frameEl: null };
  var R = function () { return V.frameEl ? V.frameEl.contentWindow : window; };
  var $ = function (s) { return R().document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(R().document.querySelectorAll(s)); };
  var sleep = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };

  function hideAdminBar(doc) {
    var st = doc.createElement('style');
    st.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important;scroll-behavior:auto!important}' +
      'body.admin-bar .site-header{top:0!important}body.admin-bar .side{top:calc(var(--hh) + 20px)!important}' +
      '::-webkit-scrollbar{display:none}';
    doc.head.appendChild(st);
  }

  async function settle(win) {
    var doc = win.document;
    Array.prototype.forEach.call(doc.images, function (i) { i.loading = 'eager'; });
    try { await doc.fonts.ready; } catch (e) { /* ignore */ }
    await Promise.all(Array.prototype.map.call(doc.images, function (i) {
      return i.complete ? 0 : Promise.race([i.decode().catch(function () {}), sleep(8000)]);
    }));
  }

  /** opts.frame: CSS selector of an iframe to film inside (mobile scene). */
  V.prep = async function (opts) {
    opts = opts || {};
    var top = document;
    var ov = top.createElement('div');
    ov.id = '__ov';
    ov.style.cssText = 'position:fixed;inset:0;background:#000;opacity:1;z-index:2147483646;pointer-events:none';
    var cap = top.createElement('div');
    cap.id = '__cap';
    cap.style.cssText = 'position:fixed;right:28px;bottom:28px;z-index:2147483645;max-width:440px;background:rgba(24,34,52,.95);color:#fff;' +
      'border-left:6px solid #f0d222;border-radius:10px;padding:14px 20px 15px 16px;box-shadow:0 10px 30px rgba(0,0,0,.35);opacity:0;pointer-events:none';
    cap.innerHTML = '<div id="__ct" style="font:800 21px/1.2 \'Archivo Variable\',Arial,sans-serif"></div>' +
      '<div id="__cs" style="font:400 16px/1.35 \'Source Sans 3 Variable\',Arial,sans-serif;color:#d6dce8;margin-top:4px"></div>';
    top.body.appendChild(cap);
    top.body.appendChild(ov);
    if (!opts.frame) { hideAdminBar(top); }
    if (opts.frame) {
      var f = top.querySelector(opts.frame);
      V.frameEl = f;
      // The iframe starts as about:blank (already "complete"): wait for the real page to arrive.
      for (var tries = 0; tries < 200; tries++) {
        var d = f.contentDocument;
        if (d && d.readyState === 'complete' && d.location.href.indexOf(location.origin) === 0 && d.querySelector('.site-header')) { break; }
        await sleep(300);
      }
      await sleep(600);
      hideAdminBar(f.contentDocument);
    }
    await settle(R());
    await sleep(500);
    return { height: R().document.documentElement.scrollHeight, view: R().innerHeight };
  };

  V.caption = function (title, sub) {
    var t = document.getElementById('__ct'), s = document.getElementById('__cs');
    if (t) { t.textContent = title || ''; }
    if (s) { s.textContent = sub || ''; s.style.display = sub ? '' : 'none'; }
  };

  V.frame = function (y, ov, cap) {
    var w = R();
    w.scrollTo({ top: y, behavior: 'instant' });
    document.getElementById('__ov').style.opacity = ov;
    var c = document.getElementById('__cap');
    c.style.opacity = cap;
    c.style.transform = 'translateY(' + Math.round((1 - cap) * 12) + 'px)';
  };

  /** Where should this waypoint scroll to right now? (layout can change when accordions open). */
  V.target = function (p) {
    var w = R(), doc = w.document;
    var max = Math.max(0, doc.documentElement.scrollHeight - w.innerHeight);
    var y = 0;
    if (p.sel) {
      var el = doc.querySelector(p.sel);
      y = el ? el.getBoundingClientRect().top + w.scrollY + (p.offset || 0) : (p.y || 0);
    } else if (p.y === 'end') { y = max; } else { y = p.y || 0; }
    if (typeof p.maxY === 'number') { y = Math.min(y, p.maxY); }
    return Math.max(0, Math.min(max, y));
  };

  V.run = function (js) {
    try { return (new Function('$', '$$', 'R', js))($, $$, R); } catch (e) { return 'event error: ' + e.message; }
  };

  V.restartHero = function () {
    $$('.hero h1,.hero .lead,.hero .actions,.hero .facts,.hero-art').forEach(function (el) {
      el.style.animation = 'none'; void el.offsetWidth; el.style.animation = '';
    });
  };

  V.$ = $; V.$$ = $$;
  window.__vid = V;
})();
