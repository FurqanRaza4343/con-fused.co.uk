// abdullah fayyaz
// Films a walkthrough of the local Con-Fused preview and writes MP4 files (H.264, no audio).
// No dependencies: system Chrome is driven over the DevTools protocol, frames are encoded by Chrome (WebCodecs), mux.js writes the MP4.
//
//   node scripts/video/record.js                         # full video  -> dist/con-fused-walkthrough-1080p.mp4 (+ 720p)
//   node scripts/video/record.js --only title,home --trim 8   # quick test of some scenes, 8 s each
//   node scripts/video/record.js --resume                # skip scenes already saved in dist/_parts (after a crash) and join everything
//
// The local site must be running first (scripts/start-local.ps1). Env: BASE (default http://127.0.0.1:9400), CHROME_PATH.
'use strict';
const fs = require('fs');
const path = require('path');
const { launch } = require('./cdp');
const { mux } = require('./mux');

const BASE = process.env.BASE || 'http://127.0.0.1:9400';
const ROOT = path.resolve(__dirname, '..', '..');
const DIST = path.join(ROOT, 'dist');
const PARTS = path.join(DIST, '_parts');
const FPS = 30, VW = 1280, VH = 720, DPR = 1.5, FADE = 9;
const arg = (name) => { const i = process.argv.indexOf('--' + name); return i > -1 ? process.argv[i + 1] : null; };
const ONLY = arg('only') ? arg('only').split(',') : null;
const TRIM = arg('trim') ? parseFloat(arg('trim')) : null;
const TAG = arg('tag') || 'walkthrough';
const RESUME = process.argv.includes('--resume');
const PROFILE = arg('profile') || path.join(process.env.TEMP || ROOT, 'cf-video-chrome-profile');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ease = (p) => p * p * (3 - 2 * p);

/* ------------------------------------------------------------------ scenes */
const FONTS = `@font-face{font-family:'Archivo Variable';src:url(/wp-content/themes/confused/assets/fonts/archivo-wdth.woff2) format('woff2');font-weight:500 900;font-stretch:100% 125%}
@font-face{font-family:'Source Sans 3 Variable';src:url(/wp-content/themes/confused/assets/fonts/source-sans-3.woff2) format('woff2');font-weight:200 900}`;
const CARD_CSS = `${FONTS}
*{box-sizing:border-box}html,body{margin:0;height:100%}
body{background:#182234;color:#fff;font-family:'Source Sans 3 Variable',Arial,sans-serif;display:flex;align-items:center;justify-content:center;text-align:center;overflow:hidden;
background-image:radial-gradient(60% 80% at 80% 15%,rgba(240,210,34,.16),transparent 60%),repeating-linear-gradient(90deg,rgba(255,255,255,.035) 0 1px,transparent 1px 80px)}
.plate{display:inline-block;background:#fff;border-radius:16px;padding:14px 26px;margin-bottom:38px;animation:rise .9s both}
.plate img{height:64px;display:block}
h1{font:800 76px/1.05 'Archivo Variable',Arial,sans-serif;margin:0 0 22px;animation:rise .9s .15s both}
.bar{width:120px;height:8px;background:#f0d222;border-radius:4px;margin:0 auto 26px;animation:grow .9s .3s both;transform-origin:center}
p{font-size:29px;line-height:1.4;color:#cfd6e4;margin:0 auto;max-width:900px;animation:rise .9s .45s both}
small{display:block;margin-top:34px;font-size:21px;color:#f0d222;letter-spacing:.08em;text-transform:uppercase;font-weight:700;animation:rise .9s .6s both}
@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes grow{from{transform:scaleX(0)}to{transform:none}}`;
const card = (h1, p, small) => `<head><meta charset="utf-8"><style>${CARD_CSS}</style></head><body><div><div class="plate"><img src="/wp-content/themes/confused/assets/img/logo.svg" alt=""></div><h1>${h1}</h1><div class="bar"></div><p>${p}</p><small>${small}</small></div></body>`;

const PHONE_CSS = `${FONTS}
*{box-sizing:border-box}html,body{margin:0;height:100%}
body{background:#182234;color:#fff;font-family:'Source Sans 3 Variable',Arial,sans-serif;display:flex;align-items:center;justify-content:center;gap:110px;overflow:hidden;
background-image:radial-gradient(60% 80% at 20% 10%,rgba(240,210,34,.14),transparent 60%),repeating-linear-gradient(90deg,rgba(255,255,255,.035) 0 1px,transparent 1px 80px)}
.txt{max-width:430px}
.txt h2{font:800 58px/1.05 'Archivo Variable',Arial,sans-serif;margin:0 0 18px}
.txt .bar{width:100px;height:8px;background:#f0d222;border-radius:4px;margin-bottom:22px}
.txt ul{list-style:none;padding:0;margin:0;font-size:26px;line-height:1.35;color:#d6dce8}
.txt li{margin-bottom:14px;padding-left:34px;position:relative}
.txt li::before{content:"";position:absolute;left:0;top:.5em;width:16px;height:9px;border-left:4px solid #f0d222;border-bottom:4px solid #f0d222;transform:rotate(-45deg)}
.phone{width:332px;height:676px;border:10px solid #0a101c;border-radius:46px;overflow:hidden;background:#fff;box-shadow:0 30px 80px rgba(0,0,0,.55),0 0 0 2px #2c3a57}
.phone iframe{width:390px;height:824px;border:0;transform:scale(.8);transform-origin:0 0;display:block}`;
const phonePage = `<head><meta charset="utf-8"><style>${PHONE_CSS}</style></head><body>
<div class="txt"><h2>On a phone</h2><div class="bar"></div><ul><li>Call and Quote buttons stay in reach</li><li>Full-screen menu with sub-menus</li><li>Same content, laid out for small screens</li></ul></div>
<div class="phone"><iframe src="/" title="Mobile preview"></iframe></div></body>`;

const sel = (s, o) => Object.assign({ sel: s }, o);
const auto = (id, url, seconds, cap, max, extra) => Object.assign({
  id, kind: 'page', url, cap,
  wps: [{ y: 0, hold: 1.1 }, { y: 'end', maxY: max, move: Math.max(0.5, seconds - 2.4), hold: 1.3 }],
}, extra || {});

const SCENES = [
  { id: 'title', kind: 'card', html: card('New website walkthrough', 'Electrical, fire and security contractor<br>Essex, London and Kent', 'Preview of the new build'), seconds: 3.4 },
  { id: 'home', kind: 'page', url: '/', cookie: true, hero: true, cap: ['Home page', 'Breaker-board house hero with call and quote buttons'], wps: [
    { y: 0, hold: 2.7, ev: [{ at: 1.5, js: "var b=$('[data-cookie=necessary]'); if(b) b.click();" }] },
    sel('.board', { offset: -104, move: 1.8, hold: 3.5, cap: ['Pick a service', 'Interactive "flip a switch" service picker'],
      ev: [{ at: 0.6, js: "$('.breaker[data-b=rewire]').click()" }, { at: 1.5, js: "$('.breaker[data-b=eicr]').click()" }, { at: 2.5, js: "$('[data-all]').click()" }] }),
    sel('#services', { offset: -84, move: 1.8, hold: 2.7, cap: ['Service list', 'Circuit-schedule style list, every row opens'],
      ev: [{ at: 0.6, js: "var s=$$('.schedule details summary'); if(s[1]) s[1].click();" }, { at: 1.5, js: "var s=$$('.schedule details summary'); if(s[4]) s[4].click();" }] }),
    sel('#landlords', { offset: -84, move: 1.8, hold: 1.9, cap: ['Landlords', 'EICR section with the five-year inspection message'] }),
    sel('section[aria-labelledby=steps-h]', { offset: -84, move: 1.8, hold: 2.0, cap: ['How it works', 'From first call to finished job'] }),
    sel('#projects', { offset: -84, move: 1.8, hold: 1.7, cap: ['Recent commercial work', 'Case studies pulled in automatically'] }),
    sel('#areas', { offset: -84, move: 1.8, hold: 1.3, cap: ['Areas covered', 'Links to every town page'] }),
    sel('#quote', { offset: -84, move: 1.8, hold: 1.7, cap: ['Free quote form', 'Spam-protected enquiry form (CRM link to be connected)'] }),
    { y: 'end', move: 2.4, hold: 1.2, cap: ['Footer', 'Services, areas, company links and cookie settings'] },
  ] },
  auto('electrical', '/electrical/', 4.6, ['Services hub', 'Every electrical service on one page'], 1500),
  auto('emergency', '/electrical/emergency-electrician/', 8.2, ['Service page', 'Photo hero, content and a quote form that follows you down'], 3300),
  auto('landlord', '/electrical/landlord-electrical-safety-certificate/', 5.6, ['Landlord safety certificate', 'Plain-English page for landlords'], 2600),
  auto('area', '/pat-testing/bexley/', 5.6, ['Service in a town', 'Same layout for every service and town page'], 2500),
  auto('areas', '/areas-covered/', 5.2, ['Areas covered', 'Every service grouped by place'], 2200),
  auto('location', '/locations/electrician-southend/', 4.6, ['Local page', 'Town pages keep their existing web addresses'], 1900),
  auto('commercial', '/commercial-work/', 5.0, ['Commercial work', 'Project case studies'], 2300),
  auto('blog', '/blog/', 4.6, ['Advice and news', 'Blog posts with images'], 1800),
  auto('post', '/does-my-house-need-rewiring/', 4.6, ['Blog article', 'Article layout with a quote form beside it'], 2300),
  auto('about', '/about/', 4.6, ['About us'], 2400),
  { id: 'gallery', kind: 'page', url: '/gallery/', cap: ['Gallery', 'Photos open in a full-screen viewer'], wps: [
    { y: 0, hold: 0.8 },
    { y: 520, move: 1.4, hold: 2.5, ev: [
      { at: 0.4, js: "var im=$$('[data-lightbox] img').filter(function(i){var r=i.getBoundingClientRect();return r.top>110&&r.bottom<R().innerHeight-20;})[0]; if(im) im.click();" },
      { at: 1.9, js: "var d=$('dialog.lightbox'); if(d&&d.open) d.close();" }] },
    { y: 'end', maxY: 1700, move: 1.0, hold: 0.2 },
  ] },
  auto('contact', '/contact/', 5.4, ['Contact page', 'Phone, email, address and an enquiry form'], 1500),
  { id: 'mobile', kind: 'mobile', cap: null, wps: [
    { y: 0, hold: 3.0, ev: [{ at: 0.4, js: "$('.nav-toggle').click()" }, { at: 1.3, js: "var t=$('.sub-toggle'); if(t) t.click();" }, { at: 2.5, js: "$('.nav-toggle').click()" }] },
    sel('.board', { offset: -90, move: 1.8, hold: 1.9, ev: [{ at: 0.5, js: "$('.breaker[data-b=ev]').click()" }] }),
    sel('#services', { offset: -80, move: 1.6, hold: 1.3, ev: [{ at: 0.5, js: "var s=$$('.schedule details summary'); if(s[2]) s[2].click();" }] }),
    sel('#quote', { offset: -80, move: 1.6, hold: 1.5 }),
  ] },
  { id: 'outro', kind: 'card', html: card('That is the tour', 'Text, images, phone number and menus can all be edited in WordPress.', 'Local preview, not live yet'), seconds: 3.6 },
];

/* ------------------------------------------------------------------ recorder */
async function main() {
  fs.mkdirSync(DIST, { recursive: true });
  const scenes = SCENES.filter((s) => !ONLY || ONLY.includes(s.id));
  const pageJs = fs.readFileSync(path.join(__dirname, 'page-inject.js'), 'utf8');
  const encJs = fs.readFileSync(path.join(__dirname, 'encoder-inject.js'), 'utf8');
  const browser = await launch(9333, PROFILE, (process.env.CHROME_FLAGS || '').split(' ').filter(Boolean));
  const S = await browser.conn.newPage(VW, VH, DPR);
  const B = await browser.conn.newPage(VW, VH, 1);
  await S.send('Animation.enable');
  const loaded = (sess) => new Promise((res) => { let done = false; sess.on('Page.loadEventFired', () => { if (!done) { done = true; res(); } }); setTimeout(() => { if (!done) { done = true; res(); } }, 120000); });
  const go = async (sess, url) => { const t = Date.now(); const p = loaded(sess); await sess.send('Page.navigate', { url }); await p; const d = Date.now() - t; if (d > 5000) { console.log(`  slow load ${url} ${d} ms`); } };

  await go(B, BASE + '/robots.txt');
  await B.eval(encJs);
  await B.eval(`ENC.init(${JSON.stringify([
    { name: '1080p', width: VW * DPR, height: VH * DPR, bitrate: 5e6 },
    { name: '720p', width: 1280, height: 720, bitrate: 2.2e6, scaled: true },
  ])}, ${FPS})`);

  let total = 0, avgMs = 180, rate = 0, pending = null;
  const t0 = Date.now();
  const partFile = (id, ext) => path.join(PARTS, `${id}.${ext}`);
  fs.mkdirSync(PARTS, { recursive: true });
  for (const sc of scenes) {
    if (RESUME && fs.existsSync(partFile(sc.id, 'json'))) { console.log(`scene ${sc.id}: already recorded, skipped`); continue; }
    await S.send('Page.bringToFront');
    const ids = [];
    const addInit = async (src) => { const r = await S.send('Page.addScriptToEvaluateOnNewDocument', { source: src }); ids.push(r.identifier); };
    await addInit(sc.cookie ? "try{localStorage.removeItem('cf_consent')}catch(e){}" : "try{localStorage.setItem('cf_consent','necessary')}catch(e){}");

    if (sc.kind === 'card') { await go(S, BASE + '/robots.txt'); await S.eval(`document.open();document.write(${JSON.stringify(sc.html)});document.close();`); await sleep(500); }
    else if (sc.kind === 'mobile') { await go(S, BASE + '/robots.txt'); await S.eval(`document.open();document.write(${JSON.stringify(phonePage)});document.close();`); }
    else { await go(S, BASE + sc.url); }
    await S.eval(pageJs);
    await S.eval(`__vid.prep(${JSON.stringify(sc.kind === 'mobile' ? { frame: 'iframe' } : {})})`);
    if (sc.kind !== 'card' && !(await S.eval(sc.kind === 'mobile' ? "!!__vid.$('.site-header')" : "!!document.querySelector('.site-header')"))) {
      throw new Error(`scene ${sc.id}: the page did not load properly (is the local site running?)`);
    }
    // Page animations run in real time but frames are captured slowly, so slow the page clock to match the video clock.
    rate = rate || 0.2;
    await S.send('Animation.setPlaybackRate', { playbackRate: rate });
    if (sc.hero) { await S.eval('__vid.restartHero()'); }

    // Timeline: a list of segments (move or hold), each with its own frame count.
    const segs = [];
    if (sc.kind === 'card') { segs.push({ hold: true, dur: sc.seconds, cap: null }); }
    else { for (const w of sc.wps) {
      const cap = w.cap || sc.cap || null;
      if (w.move) { segs.push({ move: true, wp: w, dur: w.move, cap }); }
      if (w.hold) { segs.push({ hold: true, dur: w.hold, ev: w.ev || [], cap }); }
    } }
    let budget = TRIM || Infinity;
    for (const sg of segs) { if (budget <= 0) { sg.dur = 0; } else { sg.dur = Math.min(sg.dur, budget); budget -= sg.dur; } }
    const live = segs.filter((s) => s.dur > 0);
    const N = live.reduce((a, s) => a + Math.round(s.dur * FPS), 0);
    // Caption runs: consecutive segments with the same caption share fade in/out.
    let runStart = 0, runKey = null, runLen = 0; const runs = [];
    let fcount = 0;
    live.forEach((sg) => {
      const key = sg.cap ? sg.cap.join('|') : '';
      const nf = Math.round(sg.dur * FPS);
      if (key !== runKey || !runs.length) { runs.push({ key, cap: sg.cap, start: fcount, len: nf }); runKey = key; } else { runs[runs.length - 1].len += nf; }
      sg.run = runs[runs.length - 1]; fcount += nf;
    });

    let f = 0, y = 0, shownRun = null;
    for (const sg of live) {
      const nf = Math.round(sg.dur * FPS);
      let y0 = y, y1 = y;
      if (sg.move) { y1 = await S.eval(`__vid.target(${JSON.stringify(sg.wp)})`); }
      const fired = new Set();
      for (let i = 0; i < nf; i++, f++) {
        const tStart = Date.now();
        if (sg.move) { y = y0 + (y1 - y0) * ease((i + 1) / nf); }
        if (sg.hold && sg.ev) { for (const e of sg.ev) { if (!fired.has(e) && i / FPS >= e.at) { fired.add(e); const r = await S.eval(`__vid.run(${JSON.stringify(e.js)})`); if (typeof r === 'string' && r.startsWith('event error')) { console.warn(sc.id, r); } } } }
        if (sg.run !== shownRun) { shownRun = sg.run; await S.eval(`__vid.caption(${JSON.stringify(sg.run.cap ? sg.run.cap[0] : '')}, ${JSON.stringify(sg.run.cap ? sg.run.cap[1] || '' : '')})`); }
        const ov = Math.max(0, 1 - Math.min(f, N - 1 - f) / FADE);
        let cap = 0;
        if (sg.run.cap) { const j = f - sg.run.start; cap = Math.max(0, Math.min(1, (j - 6) / 10, (sg.run.len - 1 - j) / 8)); cap = ease(cap); }
        await S.eval(`__vid.frame(${y.toFixed(2)}, ${ov.toFixed(3)}, ${cap.toFixed(3)})`);
        const shot = await S.send('Page.captureScreenshot', { format: 'jpeg', quality: 90, optimizeForSpeed: true });
        if (pending) { await pending; }
        pending = B.eval(`ENC.add(${JSON.stringify(shot.data)})`);
        total++;
        const ms = Date.now() - tStart;
        avgMs = avgMs * 0.9 + ms * 0.1;
        const want = Math.min(1, Math.max(0.04, (1000 / FPS) / avgMs));
        if (Math.abs(want - rate) > rate * 0.2) { rate = want; await S.send('Animation.setPlaybackRate', { playbackRate: rate }); }
      }
    }
    for (const id of ids) { await S.send('Page.removeScriptToEvaluateOnNewDocument', { identifier: id }); }
    if (pending) { await pending; pending = null; }
    const metas = await B.eval('ENC.drain()');
    for (let i = 0; i < metas.length; i++) {
      const m = metas[i];
      if (!m.monotonic) { console.warn('warning: encoder produced out-of-order frames for', m.name); }
      const chunks = [];
      for (let off = 0; off < m.total; off += 3 * 1024 * 1024) { chunks.push(Buffer.from(await B.eval(`ENC.slice(${i}, ${off}, ${Math.min(3 * 1024 * 1024, m.total - off)})`), 'base64')); }
      fs.writeFileSync(partFile(sc.id, m.name + '.bin'), Buffer.concat(chunks));
    }
    fs.writeFileSync(partFile(sc.id, 'json'), JSON.stringify({ outs: metas.map((m) => ({ name: m.name, width: m.width, height: m.height, n: m.n, sizes: m.sizes, keys: m.keys, avcC: m.avcC })) }));
    console.log(`scene ${sc.id}: ${N} frames | total ${total} (${(total / FPS).toFixed(1)} s) | ${((Date.now() - t0) / 1000).toFixed(0)} s elapsed | ~${Math.round(avgMs)} ms/frame`);
  }
  await browser.close();

  // Join every saved scene, in storyboard order, into one MP4 per size.
  const have = SCENES.filter((sc) => fs.existsSync(partFile(sc.id, 'json')));
  const missing = SCENES.filter((sc) => !have.includes(sc)).map((sc) => sc.id);
  if (missing.length) { console.warn('scenes not recorded yet (left out):', missing.join(', ')); }
  for (const name of ['1080p', '720p']) {
    const samples = []; let info = null;
    for (const sc of have) {
      const meta = JSON.parse(fs.readFileSync(partFile(sc.id, 'json'), 'utf8')).outs.find((o) => o.name === name);
      const all = fs.readFileSync(partFile(sc.id, name + '.bin'));
      let pos = 0;
      meta.sizes.forEach((sz, k) => { samples.push({ data: all.subarray(pos, pos + sz), key: !!meta.keys[k] }); pos += sz; });
      if (!info) { info = meta; }
    }
    const mp4 = mux({ width: info.width, height: info.height, fps: FPS, avcC: Buffer.from(info.avcC), samples });
    const file = path.join(DIST, `con-fused-${TAG}-${name}.mp4`);
    fs.writeFileSync(file, mp4);
    console.log(`wrote ${file}  ${(mp4.length / 1048576).toFixed(1)} MB  ${samples.length} frames  ${(samples.length / FPS).toFixed(1)} s`);
  }
}

main().catch((e) => { console.error('FAILED:', e); process.exit(1); });
