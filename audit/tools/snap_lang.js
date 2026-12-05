// لقطات كل الصفحات بلغة معيّنة: node audit/tools/snap_lang.js <pages.json> <demo_password> [lang=fr]
// pages.json: [[tag, path], ...] حيث tag = demo-admin | demo-surv | demo-compta | demo-prof1 | platform-owner | guest
// (تُولَّد من الزحف: UI_LANG=fr php audit/tools/crawl.php <dir> <pass> ثم _index.txt)
// تحفظ في audit/screenshots/$OUT/2-<lang>-<role>-<page>-<width>.jpg على عرضي 360 و1366.
const { chromium } = require('playwright');
const fs = require('fs');
const [file, demoPass, lang = 'fr'] = process.argv.slice(2);
const B = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = `${__dirname}/../screenshots/${process.env.OUT || 'phase2b'}`;
fs.mkdirSync(OUT, { recursive: true });
const pages = JSON.parse(fs.readFileSync(file, 'utf8'));
const creds = { 'demo-admin': ['demo', 'admin', demoPass], 'demo-surv': ['demo', 'surv', demoPass], 'demo-compta': ['demo', 'compta', demoPass],
  'demo-prof1': ['demo', 'prof1', demoPass], 'platform-owner': ['', 'owner', process.env.OWNER_PASS || 'Platf0rm2026'] };
const slug = p => (p.replace(/^\//, '').replace(/[^a-z0-9]+/gi, '-').replace(/-+$/, '') || 'home').slice(0, 60);
(async () => {
  const b = await chromium.launch();
  const errors = [];
  for (const w of [360, 1366]) {
    const ctxs = {};
    for (const [tag, path] of pages) {
      if (!ctxs[tag]) {
        const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 }, deviceScaleFactor: 1, hasTouch: w < 800 });
        await ctx.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
        await ctx.addCookies([{ name: 'lang', value: lang, url: B }]);
        const p = await ctx.newPage();
        p.on('pageerror', e => errors.push(`${tag} ${p.url()}: ${e.message}`));
        if (creds[tag]) {
          const [code, user, pass] = creds[tag];
          await p.goto(B + '/login');
          await p.fill('[name=school_code]', code); await p.fill('[name=username]', user); await p.fill('[name=password]', pass);
          await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
        }
        ctxs[tag] = p;
      }
      const p = ctxs[tag];
      const resp = await p.goto(B + path);
      const role = tag.replace(/^(demo|platform)-/, '');
      await p.screenshot({ path: `${OUT}/${process.env.PREFIX || "2"}-${lang}-${role}-${slug(path)}-${w}.jpg`, type: 'jpeg', quality: 50, fullPage: w > 800 });
      const dir = await p.evaluate(() => document.documentElement.dir);
      if (resp.status() !== 200 || dir !== (lang === 'ar' ? 'rtl' : 'ltr')) errors.push(`${w} ${tag} ${path}: ${resp.status()} dir=${dir}`);
    }
    for (const p of Object.values(ctxs)) await p.context().close();
    console.log(w, 'done', pages.length);
  }
  await b.close();
  if (errors.length) { console.error(errors.join('\n')); process.exit(1); }
})();
