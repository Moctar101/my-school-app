// مقاييس اللمس والخط على عرض 360: node audit/tools/touch.js /path1 /path2 ...
// المستثنى (كما في WCAG 2.5.8): الروابط المضمّنة داخل النص، والعناصر المخفية بصرياً (skip-link، btn-check).
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 360, height: 780 }, hasTouch: true });
  await ctx.route(/fonts\./, r => r.abort());
  const p = await ctx.newPage();
  await p.goto('http://127.0.0.1:8000/login'); await p.fill('[name=username]', 'najah'); await p.fill('[name=password]', 'Madrasa2026x');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  let totalSmall = 0, minFont = 99;
  for (const u of process.argv.slice(2)) {
    await p.goto('http://127.0.0.1:8000' + u);
    const r = await p.evaluate(() => {
      const vis = el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 2 && r.height > 2 && s.visibility !== 'hidden' && s.display !== 'none' && s.opacity !== '0' && r.top > -100; };
      const inlineText = el => el.tagName === 'A' && getComputedStyle(el).display === 'inline';
      const t = [...document.querySelectorAll('a,button,input:not([type=hidden]),select,textarea,[role=button]')]
        .filter(el => vis(el) && !inlineText(el) && !el.classList.contains('btn-check') && !el.classList.contains('skip-link'));
      const small = t.filter(el => { const r = el.getBoundingClientRect(); return Math.round(r.height) < 44 || (Math.round(r.width) < 44 && !['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName)); });
      const fonts = [...document.querySelectorAll('body *')].filter(el => vis(el) && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()))
        .map(el => parseFloat(getComputedStyle(el).fontSize));
      return { total: t.length, small: small.length, examples: [...new Set(small.slice(0, 5).map(el => el.tagName + '.' + [...el.classList].join('.') + ' ' + Math.round(el.getBoundingClientRect().width) + 'x' + Math.round(el.getBoundingClientRect().height)))], minFont: Math.min(...fonts) };
    });
    totalSmall += r.small; minFont = Math.min(minFont, r.minFont);
    console.log(`${u.padEnd(34)} small ${String(r.small).padStart(3)}/${String(r.total).padEnd(4)} minFont ${r.minFont.toFixed(1)}  ${r.examples.join(' | ')}`);
  }
  console.log(`TOTAL small=${totalSmall} minFont=${minFont.toFixed(1)}`);
  await b.close();
})();
