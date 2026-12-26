// abdullah fayyaz
// QA helper: screenshots of the local site at a desktop or phone size, with several scroll positions per page
// stitched side by side into one PNG (so one image shows a lot of the page).
//
//   node scripts/video/shots.js <outfile.png> <url-or-path> [--mobile] [--ys 0,700,1400] [--eval "js to run first"] [--wait 1500]
//
// Needs the local site running and Chrome/Edge installed. Writes raw slices next to the output and a stitched sheet
// when Python with Pillow is available (C:/Python314/python).
'use strict';
const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');
const { launch } = require('./cdp');

const args = process.argv.slice(2);
const out = args[0];
const target = args[1];
const flag = (n) => args.includes('--' + n);
const val = (n, d) => { const i = args.indexOf('--' + n); return i > -1 ? args[i + 1] : d; };
const MOBILE = flag('mobile');
const YS = val('ys', '0').split(',').map(Number);
const W = MOBILE ? 390 : 1280, H = MOBILE ? 844 : 720, DPR = MOBILE ? 2 : 1;
const BASE = process.env.BASE || 'http://127.0.0.1:9400';
const url = target.startsWith('http') ? target : BASE + (target.startsWith('/') ? '' : '/') + target;

(async () => {
  const profile = path.join(process.env.TEMP || '.', 'cf-shots-profile');
  const b = await launch(9336, profile, ['--disable-gpu']);
  const p = await b.conn.newPage(W, H, DPR);
  if (MOBILE) {
    await p.send('Emulation.setDeviceMetricsOverride', { width: W, height: H, deviceScaleFactor: DPR, mobile: true });
    await p.send('Emulation.setTouchEmulationEnabled', { enabled: true });
  }
  await p.send('Page.addScriptToEvaluateOnNewDocument', { source: "try{localStorage.setItem('cf_consent','necessary')}catch(e){}" });
  const loaded = new Promise((r) => { p.on('Page.loadEventFired', r); setTimeout(r, 120000); });
  await p.send('Page.navigate', { url });
  await loaded;
  await p.eval(`(()=>{const s=document.createElement('style');s.textContent='#wpadminbar{display:none!important}html{margin-top:0!important;scroll-behavior:auto!important}body.admin-bar .site-header{top:0!important}';document.head.appendChild(s);document.querySelectorAll('img[loading=lazy]').forEach(i=>i.loading='eager');})()`);
  await new Promise((r) => setTimeout(r, parseInt(val('wait', '1800'), 10)));
  if (val('eval', '')) { const r = await p.eval(val('eval', '')); if (r !== undefined) { console.log('eval ->', JSON.stringify(r)); } await new Promise((r2) => setTimeout(r2, 900)); }
  const info = await p.eval('JSON.stringify({h:document.documentElement.scrollHeight,w:document.documentElement.scrollWidth,iw:innerWidth})');
  console.log('page', info);
  const files = [];
  for (let i = 0; i < YS.length; i++) {
    await p.eval(`window.scrollTo({top:${YS[i]},behavior:'instant'})`);
    await new Promise((r) => setTimeout(r, 1100));
    const shot = await p.send('Page.captureScreenshot', { format: 'png' });
    const f = out.replace(/\.png$/, `.${i}.png`);
    fs.writeFileSync(f, Buffer.from(shot.data, 'base64'));
    files.push(f);
  }
  await b.close();
  const py = 'C:/Python314/python';
  const code = `from PIL import Image\nimport sys\nfs=sys.argv[2:]\nims=[Image.open(f).convert('RGB') for f in fs]\nh=max(i.height for i in ims)\nsc=${MOBILE ? 0.62 : 0.78}\nims=[i.resize((int(i.width*sc),int(i.height*sc))) for i in ims]\nw=sum(i.width for i in ims)+6*(len(ims)-1)\nsheet=Image.new('RGB',(w,max(i.height for i in ims)),(40,40,40))\nx=0\nfor i in ims:\n    sheet.paste(i,(x,0)); x+=i.width+6\nsheet.save(sys.argv[1])`;
  const r = spawnSync(py, ['-c', code, out, ...files], { encoding: 'utf8' });
  if (r.status !== 0) { console.log('stitch failed:', r.stderr); } else { files.forEach((f) => fs.unlinkSync(f)); console.log('wrote', out); }
})().catch((e) => { console.error(e); process.exit(1); });
