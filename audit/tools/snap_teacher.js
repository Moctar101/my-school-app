// لقطات مساحة الأستاذ (2-4) على 360 و1366: node audit/tools/snap_teacher.js <demo_password>
const { chromium } = require('playwright');
const B = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = `${__dirname}/../screenshots/${process.env.OUT || 'phase2a'}`;
const pass = process.argv[2];
(async () => {
  const b = await chromium.launch();
  for (const w of [360, 1366]) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 } });
    await ctx.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
    const p = await ctx.newPage();
    const shot = (n, full) => p.screenshot({ path: `${OUT}/24-teacher-${n}-${w}-after.jpg`, type: 'jpeg', quality: 55, fullPage: full ?? w > 800 });
    await p.goto(B + '/login');
    await p.fill('[name=school_code]', 'demo'); await p.fill('[name=username]', 'prof4'); await p.fill('[name=password]', pass);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await shot('home');
    await Promise.all([p.waitForNavigation(), p.click('a[href*="/teacher/attendance?a="]')]);
    await Promise.all([p.waitForNavigation(), p.selectOption('select[name=period]', 'الحصة 3')]);
    await shot('attendance');
    const labels = await p.$$('label.st-a');
    await labels[1].click(); await labels[4].click();
    await (await p.$$('label.st-l'))[6].click();
    await Promise.all([p.waitForNavigation(), p.click('.sticky-bar button[type=submit]')]);
    await shot('attendance-saved');
    await p.goto(B + '/teacher/grades');
    await shot('grades-locked');
    const a = await p.$eval('select[name=a]', s => s.value);
    await p.goto(`${B}/teacher/grades?a=${a}&term=2`);
    await shot('grades-open');
    const r = await p.goto(B + '/payments');
    console.log(w, '/payments', r.status());
    await shot('403', false);
    await ctx.close();
  }
  await b.close();
})().catch(e => { console.error(e); process.exit(1); });
