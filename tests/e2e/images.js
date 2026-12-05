// المرحلة 2-أ (2-1): تصغير الصور في المتصفح قبل الرفع — صور هاتف 4080×3060 و8000×6000.
//   node tests/e2e/images.js [BASE_URL]      (يحتاج Playwright + بيانات tests/run.sh: المدرسة najah)
// يولّد الصورتين داخل المتصفح (ضجيج ملون ⇒ ملف JPEG كبير كصور الكاميرا)، يرفعهما من نموذج التلميذ،
// ويتأكد أن الملف المرسل ≤ 1600 بكسل وأقل من 1 م.ب، وأن الخادم حفظ الصورة.
const { chromium } = require('playwright');
const BASE = process.argv[2] || process.env.BASE_URL || 'http://127.0.0.1:8000';
let ok = 0, fail = 0;
const check = (c, m) => { c ? ok++ : fail++; console.log((c ? '  ✓ ' : 'FAIL: ') + m); };

(async () => {
  const b = await chromium.launch();
  const p = await (await b.newContext({ viewport: { width: 360, height: 780 } })).newPage();
  await p.goto(BASE + '/login');
  await p.fill('[name=school_code]', 'najah'); await p.fill('[name=username]', 'admin'); await p.fill('[name=password]', 'Madrasa2026x');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(BASE + '/students');
  const href = await p.getAttribute('a.person', 'href');
  const id = href.match(/students\/(\d+)/)[1];

  for (const [w, h] of [[4080, 3060], [8000, 6000]]) {
    await p.goto(BASE + '/students/' + id + '/edit');
    // صورة «كاميرا»: ضجيج في كتل صغيرة حتى يبقى JPEG كبيراً
    const b64 = await p.evaluate(async ([w, h]) => {
      const c = document.createElement('canvas'); c.width = w; c.height = h;
      const x = c.getContext('2d');
      const g = x.createLinearGradient(0, 0, w, h); g.addColorStop(0, '#2a6'); g.addColorStop(1, '#a52');
      x.fillStyle = g; x.fillRect(0, 0, w, h);
      const tile = x.createImageData(256, 256);
      for (let i = 0; i < tile.data.length; i += 4) { tile.data[i] = Math.random() * 255; tile.data[i + 1] = Math.random() * 255; tile.data[i + 2] = Math.random() * 255; tile.data[i + 3] = 255; }
      for (let yy = 0; yy < h; yy += 512) for (let xx = 0; xx < w; xx += 512) x.putImageData(tile, xx, yy);
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.95));
      const buf = new Uint8Array(await blob.arrayBuffer());
      let s = ''; for (let i = 0; i < buf.length; i += 0x8000) s += String.fromCharCode.apply(null, buf.subarray(i, i + 0x8000));
      return btoa(s);
    }, [w, h]);
    const original = Buffer.from(b64, 'base64');
    await p.setInputFiles('input[name=photo]', { name: `IMG_${w}.jpg`, mimeType: 'image/jpeg', buffer: original });
    await p.waitForFunction(() => !document.querySelector('input[name=photo]').hasAttribute('data-busy'), null, { timeout: 30000 });
    const sent = await p.evaluate(async () => {
      const f = document.querySelector('input[name=photo]').files[0];
      const bmp = await createImageBitmap(f);
      return { size: f.size, type: f.type, w: bmp.width, h: bmp.height, note: document.querySelector('.img-note').textContent };
    });
    const mb = (original.length / 1048576).toFixed(1);
    check(Math.max(sent.w, sent.h) === 1600 && sent.type === 'image/jpeg', `${w}×${h} (${mb} م.ب) ⇒ ${sent.w}×${sent.h} JPEG`);
    check(sent.size < 1048576, `الملف المرسل ${(sent.size / 1024).toFixed(0)} ك.ب (< 1 م.ب)`);
    check(sent.note.includes('صُغّرت'), 'رسالة التصغير ظاهرة: ' + sent.note);
    check(await p.isEnabled('form.form-card button[type=submit]'), 'زر الحفظ يعود متاحاً بعد التصغير');
    await Promise.all([p.waitForNavigation(), p.click('form.form-card button[type=submit]')]);
    const flash = await p.textContent('.flash').catch(() => '');
    check(/تم|حُفظ|حفظ/.test(flash) && !/danger/.test(await p.getAttribute('.flash', 'class') || ''), 'الخادم قبل الصورة: ' + flash.trim().slice(0, 60));
    const img = await p.request.get(BASE + '/students/' + id + '/photo');
    check(img.status() === 200 && (img.headers()['content-type'] || '').startsWith('image/'), 'صورة التلميذ محفوظة وتُعرض');
  }
  await b.close();
  console.log(`images: ok=${ok} fail=${fail}`);
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
