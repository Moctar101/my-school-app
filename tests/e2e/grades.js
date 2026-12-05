// المرحلة 2-أ (2-3): شاشة المادة كاملة — لصق عمود/جدول من Excel، Enter، المعدل الحي، المسودة في المتصفح، وانقطاع الشبكة.
//   node tests/e2e/grades.js [BASE_URL]      (بعد tests/run.sh: المدرسة najah)
const { chromium } = require('playwright');
const BASE = process.argv[2] || process.env.BASE_URL || 'http://127.0.0.1:8000';
const SHOTS = `${__dirname}/../../audit/screenshots/phase2a`;
let ok = 0, fail = 0;
const check = (c, m) => { c ? ok++ : fail++; console.log((c ? '  ✓ ' : 'FAIL: ') + m); };

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 360, height: 780 } });
  const p = await ctx.newPage();
  p.on('dialog', d => d.accept());
  await p.goto(BASE + '/login');
  await p.fill('[name=school_code]', 'najah'); await p.fill('[name=username]', 'surv'); await p.fill('[name=password]', 'Raqib2026xx');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

  // قسم إعدادي فيه 3 تلاميذ على الأقل
  await p.goto(BASE + '/results/entry');
  const ids = await p.$$eval('select[name=class_id] option', os => os.map(o => o.value));
  let url = null;
  for (const id of ids) {
    await p.goto(`${BASE}/results/entry?class_id=${id}&term=3`);
    if (await p.$('.grade-table:not(.is-primary)') && (await p.$$('tr[data-row]')).length >= 3) { url = p.url(); break; }
  }
  check(!!url, 'قسم إعدادي بتلاميذ');
  await p.evaluate(() => localStorage.clear());
  await p.goto(url);
  const val = (r, c) => p.$eval(`tr[data-row]:nth-child(${r + 1}) .grade-input[data-col="${c}"]`, i => i.value);
  const cell = (r, c) => `tr[data-row]:nth-child(${r + 1}) .grade-input[data-col="${c}"]`;
  const paste = (sel, text) => p.$eval(sel, (el, t) => {
    el.focus();
    const dt = new DataTransfer(); dt.setData('text/plain', t);
    el.dispatchEvent(new ClipboardEvent('paste', { clipboardData: dt, bubbles: true, cancelable: true }));
  }, text);

  // 1) لصق عمود من Excel في ف1
  await paste(cell(0, 0), '12\r\n13,5\r\n25\r\n');
  check(await val(0, 0) === '12' && await val(1, 0) === '13.5' && await val(2, 0) === '25', 'لصق عمود: 3 قيم تنزل في العمود (والفاصلة ⇒ نقطة)');
  check(await p.$eval(cell(2, 0), i => i.classList.contains('is-invalid')), '25 > 20 معلَّمة غير صالحة');
  // 2) لصق جدول (ف1 ف2 امتحان) في السطر الأول
  await paste(cell(0, 0), '10\t11\t12');
  check(await val(0, 0) === '10' && await val(0, 1) === '11' && await val(0, 2) === '12', 'لصق سطر بأعمدة: يملأ ف1 وف2 والامتحان');
  check((await p.textContent('tr[data-row]:nth-child(1) [data-avg]')).trim() === '11.5', 'المعدل الحي: (10.5 + 12×2) ÷ 3 = 11.5');
  // 3) Enter ينزل في نفس العمود
  await p.focus(cell(0, 1)); await p.keyboard.press('Enter');
  check(await p.evaluate(() => document.activeElement.dataset.col === '1' && document.activeElement.closest('tr').rowIndex === 2), 'Enter ينقل إلى التلميذ التالي في نفس العمود');
  await p.keyboard.type('14');

  // 4) المسودة: إعادة تحميل الصفحة دون حفظ ⇒ شريط «استرجاع»
  await p.waitForTimeout(600);
  const key = await p.$eval('form[data-grades]', f => f.dataset.draftKey);
  check(await p.evaluate(k => !!localStorage.getItem(k), key), 'المسودة محفوظة في localStorage');
  await p.goto(url);
  check(await val(0, 0) !== '10', 'بعد إعادة التحميل: القيم غير المحفوظة ليست في الخادم');
  check(await p.isVisible('[data-draft-banner]'), 'شريط «توجد مسودة غير محفوظة» ظاهر');
  await p.screenshot({ path: `${SHOTS}/23-grades-draft-360-after.jpg`, type: 'jpeg', quality: 55 });
  await p.click('[data-draft-restore]');
  check(await val(0, 0) === '10' && await val(1, 1) === '14' && await val(2, 0) === '25', 'الاسترجاع يعيد كل القيم');

  // 5) الحفظ يرفض القيمة غير الصالحة، ثم يحفظ ويحذف المسودة
  await p.click('.sticky-bar button[type=submit]:not([name])');
  check(p.url() === url && await p.evaluate(() => document.activeElement.classList.contains('is-invalid')), 'لا إرسال مع درجة غير صالحة (التركيز عليها)');
  await p.fill(cell(2, 0), '15');
  await p.dispatchEvent(cell(2, 0), 'input');
  await Promise.all([p.waitForNavigation(), p.click('.sticky-bar button[type=submit]:not([name])')]);
  check(await val(0, 2) === '12' && await val(2, 0) === '15', 'الحفظ: القيم في الخادم');
  check(await p.evaluate(k => localStorage.getItem(k) === null, key) && !(await p.isVisible('[data-draft-banner]')), 'بعد الحفظ الناجح حُذفت المسودة تلقائياً');

  // 6) انقطاع الشبكة: لا إرسال، والمسودة باقية
  await ctx.setOffline(true);
  await p.fill(cell(0, 0), '9'); await p.dispatchEvent(cell(0, 0), 'input');
  await p.click('.sticky-bar button[type=submit]:not([name])');
  await p.waitForTimeout(300);
  check((await p.textContent('[data-draft-state]')).includes('لا اتصال') && await p.evaluate(k => JSON.parse(localStorage.getItem(k)).v['score[فرض1][' + document.querySelector('tr[data-row] .grade-input').name.match(/\]\[(\d+)\]/)[1] + ']'] === '9', key),
    'دون شبكة: رسالة واضحة والدرجة محفوظة على الجهاز');
  await ctx.setOffline(false);
  await Promise.all([p.waitForNavigation(), p.click('.sticky-bar button[type=submit]:not([name])')]);
  check(await val(0, 0) === '9', 'عودة الشبكة: الحفظ نجح');

  // تنظيف: إفراغ ما أدخلناه
  for (let r = 0; r < 3; r++) for (let c = 0; c < 3; c++) await p.fill(cell(r, c), '');
  await Promise.all([p.waitForNavigation(), p.click('.sticky-bar button[type=submit]:not([name])')]);
  await b.close();
  console.log(`grades-e2e: ok=${ok} fail=${fail}`);
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
