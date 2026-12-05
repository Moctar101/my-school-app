// المرحلة 2-أ (2-2): الاستيراد من المتصفح — رفع CSV، المعاينة، ثم زر «استيراد» بحلقة الدفعات (JavaScript) حتى النهاية.
//   node tests/e2e/import.js [BASE_URL]      (بعد tests/run.sh: المدرسة najah)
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
  await p.goto(BASE + '/students/import');
  const cls = await p.evaluate(async (base) => {
    const html = await (await fetch(base + '/students/create')).text();
    return new DOMParser().parseFromString(html, 'text/html').querySelector('#class_id option[value]:not([value=""])').textContent.trim();
  }, BASE);
  let csv = 'الاسم الكامل,الجنس,تاريخ الميلاد,القسم\n';
  for (let i = 0; i < 230; i++) csv += `تلميذ المتصفح ${i},${i % 2 ? 'أنثى' : 'ذكر'},2016-01-${String(i % 28 + 1).padStart(2, '0')},${cls}\n`;
  await p.setInputFiles('input[name=file]', { name: 'browser.csv', mimeType: 'text/csv', buffer: Buffer.from(csv) });
  await Promise.all([p.waitForNavigation(), p.click('form[enctype] button[type=submit]')]);
  check((await p.textContent('form[data-import-run] button')).includes('استيراد 230'), 'المعاينة: 230 تلميذاً جاهزاً');
  await p.screenshot({ path: `${__dirname}/../../audit/screenshots/phase2a/22-import-preview-360-after.jpg`, type: 'jpeg', quality: 55 });
  const t0 = Date.now();
  await Promise.all([p.waitForURL(/t=/, { timeout: 30000 }), p.waitForSelector('text=انتهى الاستيراد', { timeout: 30000 }), p.click('form[data-import-run] button')]);
  check((await p.textContent('main')).includes('أُضيف 230'), `حلقة الدفعات أكملت 230 تلميذاً (${Date.now() - t0} مللي ث)`);
  await p.screenshot({ path: `${__dirname}/../../audit/screenshots/phase2a/22-import-done-360-after.jpg`, type: 'jpeg', quality: 55 });
  await b.close();
  console.log(`import-e2e: ok=${ok} fail=${fail}`);
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
