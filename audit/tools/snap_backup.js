// لقطات النسخة الاحتياطية (2-6) على 360 و1366: node audit/tools/snap_backup.js <demo_password> <owner_password>
const { chromium } = require('playwright');
const fs = require('fs');
const B = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = `${__dirname}/../screenshots/${process.env.OUT || 'phase2a'}`;
const [demoPass, ownerPass] = process.argv.slice(2);
const login = async (p, code, user, pass) => {
  await p.goto(B + '/login');
  await p.fill('[name=school_code]', code); await p.fill('[name=username]', user); await p.fill('[name=password]', pass);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
};
(async () => {
  const b = await chromium.launch();
  let file = null;
  for (const w of [360, 1366]) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 }, acceptDownloads: true });
    await ctx.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
    const p = await ctx.newPage();
    await login(p, 'demo', 'admin', demoPass);
    await p.goto(B + '/backup');
    await p.screenshot({ path: `${OUT}/26-backup-admin-${w}-after.jpg`, type: 'jpeg', quality: 55, fullPage: w > 800 });
    if (!file) {
      const [dl] = await Promise.all([p.waitForEvent('download'), p.click('a[href$="/backup/download"]')]);
      file = `${require('os').tmpdir()}/${dl.suggestedFilename()}`;
      await dl.saveAs(file);
      console.log('downloaded', dl.suggestedFilename(), fs.statSync(file).size, 'bytes');
    }
    await ctx.close();
    const ctx2 = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 } });
    await ctx2.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
    const o = await ctx2.newPage();
    await login(o, '', 'owner', ownerPass);
    await o.goto(B + '/platform/schools');
    const href = await o.$eval('a[href*="/platform/schools/"]:has-text("عرض")', a => a.getAttribute('href')).catch(() => null);
    const demoUrl = href || (B + '/platform/schools/3');
    await o.goto(demoUrl.startsWith('http') ? demoUrl : B + demoUrl);
    await o.setInputFiles('form[action$="/backup"] input[type=file]', file);
    await Promise.all([o.waitForNavigation(), o.click('form[action$="/backup"] button')]);
    await o.screenshot({ path: `${OUT}/26-backup-restore-preview-${w}-after.jpg`, type: 'jpeg', quality: 55, fullPage: w > 800 });
    await ctx2.close();
  }
  await b.close();
})().catch(e => { console.error(e); process.exit(1); });
