// لقطات: node audit/tools/snap.js <tag> <phase> <code/user> <pass> name=/url [name=/url ...]
// تحفظ في audit/screenshots/$OUT/<tag>-<name>-<width>-<phase>.jpg على عرضي 360 و1366 (OUT افتراضياً phase2a).
// المستخدم بصيغة «رمز_المدرسة/اسم_المستخدم»، والمالك بلا رمز: «/owner». و«-» = دون دخول.
const { chromium } = require('playwright');
const [tag, phase, user, pass, ...pairs] = process.argv.slice(2);
const B = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = `${__dirname}/../screenshots/${process.env.OUT || 'phase2a'}`;
require('fs').mkdirSync(OUT, { recursive: true });
(async () => {
  const b = await chromium.launch();
  for (const w of [360, 1366]) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 }, deviceScaleFactor: 1 });
    await ctx.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
    const p = await ctx.newPage();
    if (user !== '-') {
      await p.goto(B + '/login');
      const [code, uname] = user.includes('/') ? user.split('/') : ['', user];
      await p.fill('[name=school_code]', code); await p.fill('[name=username]', uname); await p.fill('[name=password]', pass);
      if (process.env.REMEMBER) await p.check('#remember');
      await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    }
    for (const pair of pairs) {
      const i = pair.indexOf('=');
      const name = pair.slice(0, i), url = pair.slice(i + 1);
      const resp = await p.goto(B + url);
      await p.screenshot({ path: `${OUT}/${tag}-${name}-${w}-${phase}.jpg`, type: 'jpeg', quality: 55, fullPage: w > 800 });
      console.log(w, name, resp.status());
    }
    await ctx.close();
  }
  await b.close();
})();
