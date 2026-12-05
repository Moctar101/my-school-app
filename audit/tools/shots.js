// لقطات متجاوبة + مقاييس: node audit/tools/shots.js
const { chromium } = require('playwright');
const fs = require('fs');
const B = 'http://127.0.0.1:8000', OUT = __dirname + '/../screenshots';
const T1 = encodeURIComponent('الأول');
const pages = [
  ['login', '/login', false], ['dashboard', '/'], ['students', '/students'], ['student', '/students/55'],
  ['student-edit', '/students/55/edit'], ['classes', '/classes'], ['payments-matrix', '/payments?class_id=7'],
  ['payment-create', '/payments/create'], ['unpaid', '/payments/unpaid'], ['results-sheet', `/results?class_id=7&term=${T1}`],
  ['results-entry', `/results/entry?class_id=7&term=${T1}`], ['attendance-roll', '/attendance/roll?class_id=7'], ['settings', '/settings'],
];
const widths = [360, 390, 768, 1024, 1366, 1920];
(async () => {
  const b = await chromium.launch();
  const metrics = [];
  for (const w of widths) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 780 : 900 }, deviceScaleFactor: 1, hasTouch: w < 800 });
    await ctx.route(/fonts\.(googleapis|gstatic)\.com/, r => r.abort());
    const p = await ctx.newPage();
    const errs = [];
    p.on('pageerror', e => errs.push(e.message));
    for (const [name, url, auth] of pages) {
      if (auth === false) { await p.goto(B + url); }
      else {
        if (!(await ctx.cookies()).length || p.url().includes('/login')) {
          await p.goto(B + '/login');
          if (p.url().includes('/login')) {
            await p.fill('[name=username]', 'najah'); await p.fill('[name=password]', 'Madrasa2026x');
            await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
          }
        }
        await p.goto(B + url);
      }
      const m = await p.evaluate(() => {
        const vis = el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; };
        const t = [...document.querySelectorAll('a,button,input:not([type=hidden]),select,textarea,[role=button]')].filter(vis);
        const small = t.filter(el => { const r = el.getBoundingClientRect(); return r.height < 44 || r.width < 44 && el.tagName !== 'INPUT'; });
        const fonts = [...document.querySelectorAll('body *')].filter(el => vis(el) && el.childNodes.length && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()))
          .map(el => parseFloat(getComputedStyle(el).fontSize));
        const tables = [...document.querySelectorAll('table')].filter(vis).map(tb => ({ w: Math.round(tb.scrollWidth), wrapped: !!tb.closest('.table-responsive') }));
        return { overflowX: document.documentElement.scrollWidth > innerWidth + 1, docW: document.documentElement.scrollWidth,
          targets: t.length, small: small.length, minFont: Math.min(...fonts), tables, sidebar: !!document.querySelector('.offcanvas, .sidebar') };
      });
      metrics.push({ w, name, ...m });
      await p.screenshot({ path: `${OUT}/${name}-${w}.jpg`, type: 'jpeg', quality: 60 });
    }
    if (errs.length) metrics.push({ w, jsErrors: errs });
    await ctx.close();
  }
  // الطباعة A4
  const ctx = await b.newContext(); await ctx.route(/fonts\./, r => r.abort());
  const p = await ctx.newPage();
  await p.goto(B + '/login'); await p.fill('[name=username]', 'najah'); await p.fill('[name=password]', 'Madrasa2026x');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const pid = 1;
  for (const [n, u] of [['print-transcript', `/results/transcript/55?term=${T1}`], ['print-receipt', `/payments/receipt?ids=${pid}`], ['print-statement', '/students/55/statement'], ['print-sheet', `/results?class_id=7&term=${T1}&print=1`]]) {
    await p.goto(B + u); await p.emulateMedia({ media: 'print' });
    await p.pdf({ path: `${OUT}/${n}.pdf`, format: 'A4' });
    await p.screenshot({ path: `${OUT}/${n}.jpg`, type: 'jpeg', quality: 60, fullPage: true });
    await p.emulateMedia({ media: 'screen' });
    metrics.push({ print: n, status: (await p.title()) });
  }
  fs.writeFileSync(__dirname + '/shots_metrics.json', JSON.stringify(metrics, null, 1));
  await b.close();
})();
