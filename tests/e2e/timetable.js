// المرحلة 2-ب (4): جدول الحصص في المتصفح على مدرسة العرض (6 أقسام، 14 أستاذاً).
//   node tests/e2e/timetable.js [BASE_URL] [--shots]
// 1) التوزيع الآلي بإبطاء المعالج ×4 (هاتف متوسط) وحساب الزمن، ثم الحفظ.
// 2) المحرر على الهاتف (لمس المادة ثم الخانة): تعارض أستاذ يظهر بالأحمر ويمنع الحفظ، ثم الإزالة.
// 3) السحب والإفلات على الحاسوب، والتثبيت، وبقاء الحصة المثبتة بعد إعادة التوزيع.
const { chromium, devices } = require('playwright');
const { execSync } = require('child_process');
const path = require('path');
const args = process.argv.slice(2);
const BASE = args.find(a => a.startsWith('http')) || process.env.BASE_URL || 'http://127.0.0.1:8000';
const SHOTS = args.includes('--shots') ? path.join(__dirname, '../../audit/screenshots/phase2b') : null;
const ROOT = path.join(__dirname, '../..');
let ok = 0, fail = 0;
const check = (c, m) => { c ? ok++ : fail++; console.log((c ? '  ✓ ' : 'FAIL: ') + m); };
const sql = q => execSync(`php -r '$c = (require "app/config/config.php")["db"]; $p = new PDO("mysql:host={$c["host"]};dbname={$c["name"]};charset=utf8mb4", $c["user"], $c["pass"]); echo json_encode($p->query(stream_get_contents(STDIN))->fetchAll(PDO::FETCH_ASSOC));'`,
  { cwd: ROOT, input: q }).toString();
const rows = q => JSON.parse(sql(q));

(async () => {
  const demo = rows("SELECT id FROM schools WHERE code = 'demo'")[0];
  if (!demo) { console.log('skip: لا توجد مدرسة عرض'); return; }
  const pass = rows("SELECT setting_value AS v FROM platform_settings WHERE setting_key = 'demo_password'")[0].v;
  sql(`DELETE FROM tt_entries WHERE school_id = ${demo.id}`);
  const b = await chromium.launch();
  const login = async (ctx) => {
    const p = await ctx.newPage();
    p.on('dialog', d => d.accept());
    p.on('pageerror', e => check(false, 'خطأ JS: ' + e.message));
    await p.goto(BASE + '/login');
    await p.fill('[name=school_code]', 'demo'); await p.fill('[name=username]', 'admin'); await p.fill('[name=password]', pass);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    return p;
  };
  const shot = async (p, name) => { if (SHOTS) await p.screenshot({ path: `${SHOTS}/${name}.png`, fullPage: true }); };

  // ---------- 1) التوزيع الآلي على «هاتف متوسط» ----------
  const phone = await b.newContext({ ...devices['Pixel 5'], viewport: { width: 360, height: 780 } });
  const m = await login(phone);
  const cdp = await phone.newCDPSession(m);
  await m.goto(BASE + '/timetable/generate');
  await shot(m, '4-generate-empty-360');
  await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  await m.tap('[data-tt-run]');
  await m.waitForSelector('[data-tt-report][data-ms]', { timeout: 60000 });
  await cdp.send('Emulation.setCPUThrottlingRate', { rate: 1 });
  const rep = await m.$eval('[data-tt-report]', e => ({ ms: +e.dataset.ms, left: +e.dataset.left, units: +e.dataset.units }));
  console.log(`  ⏱  التوزيع على هاتف متوسط (CPU ×4): ${rep.ms} ms — ${rep.units - rep.left}/${rep.units} حصة`);
  check(rep.units === 146 && rep.left === 0, `كل الحصص (${rep.units}) موزعة بلا نقص`);
  check(rep.ms < 5000, 'الزمن أقل من 5 ثوانٍ');
  check((await m.$$('[data-tt-preview] table')).length === 6, 'معاينة لكل قسم من الأقسام الستة');
  await shot(m, '4-generate-result-360');
  await m.tap('[data-tt-gsave]');
  await m.waitForFunction(() => document.querySelector('[data-tt-gstatus]').classList.contains('text-success'), null, { timeout: 15000 });
  const saved = rows(`SELECT class_id, day, num, subject_id, employee_id FROM tt_entries WHERE school_id = ${demo.id}`);
  check(saved.length === 146, 'الخادم حفظ 146 حصة');
  const clash = new Set(), dup = new Set(); let bad = 0;
  saved.forEach(r => { const k = r.employee_id + '@' + r.day + '-' + r.num; if (r.employee_id && clash.has(k)) bad++; clash.add(k); });
  check(bad === 0, 'لا أستاذ في قسمين في الوقت نفسه');
  const perDay = {}; let spread = 0;
  const hours = {}; rows(`SELECT class_id, subject_id, COUNT(*) AS n FROM tt_entries WHERE school_id = ${demo.id} GROUP BY class_id, subject_id`).forEach(r => { hours[r.class_id + ':' + r.subject_id] = +r.n; });
  saved.forEach(r => { const k = r.class_id + ':' + r.subject_id + ':' + r.day; perDay[k] = (perDay[k] || 0) + 1; });
  Object.keys(perDay).forEach(k => { const [c, s] = k.split(':'); if (perDay[k] > Math.ceil(hours[c + ':' + s] / 5)) spread++; });
  check(spread === 0, 'كل مادة موزعة على أيام مختلفة (لا تتجاوز حصتها اليومية)');

  // ---------- 2) المحرر على الهاتف: لمس ثم لمس، والتعارض بالأحمر ----------
  const cls = rows(`SELECT id FROM classes WHERE school_id = ${demo.id} ORDER BY id`).map(r => +r.id);
  await m.goto(`${BASE}/timetable?class_id=${cls[0]}`);
  const D = JSON.parse(await m.textContent('#tt-data'));
  // قسم ومادة يكون أستاذها مشغولاً في قسم آخر في خانة ما
  let target = null;
  for (const l of D.lessons.filter(l => l.teacher_id)) {
    const e = D.entries.find(e => e.class_id !== l.class_id && e.teacher_id === l.teacher_id);
    if (e) { target = { cid: l.class_id, sid: l.subject_id, slot: e.day + '-' + e.num }; break; }
  }
  const edCls = target ? target.cid : cls[0];
  const edHours = D.lessons.filter(l => l.class_id === edCls).reduce((a, l) => a + l.hours, 0);
  if (edCls !== cls[0]) await m.goto(`${BASE}/timetable?class_id=${edCls}`);
  check(!!target, 'وُجدت خانة يكون فيها أستاذ المادة مشغولاً');
  await m.tap(`[data-lesson="${target.sid}"]`);
  check(await m.$eval(`[data-lesson="${target.sid}"]`, e => e.classList.contains('selected')), 'لمس المادة يختارها');
  check((await m.$$('td.blocked')).length > 0, 'الخانات التي لا يصلح فيها أستاذها مظللة');
  await m.tap(`td[data-slot="${target.slot}"]`);
  check(await m.$eval(`td[data-slot="${target.slot}"]`, e => e.classList.contains('conflict')), 'التعارض يظهر بالأحمر فوراً');
  check(await m.$eval('[data-tt-save]', e => e.disabled) && (await m.$$('[data-tt-conflicts] li')).length >= 1, 'زر الحفظ معطل وقائمة التعارضات ظاهرة');
  await shot(m, '4-editor-conflict-360');
  await m.tap(`td[data-slot="${target.slot}"]`);
  check(await m.isVisible('[data-tt-selbar]'), 'لمس الحصة يظهر شريط (تثبيت/حذف)');
  await m.tap('[data-tt-remove]');
  check(!(await m.$('td.conflict')), 'الحذف يزيل التعارض');
  await phone.close();

  // ---------- 3) الحاسوب: سحب وإفلات، تثبيت، حفظ، وإعادة التوزيع تحترم المثبت ----------
  const desk = await b.newContext({ viewport: { width: 1366, height: 900 } });
  const d = await login(desk);
  await d.goto(`${BASE}/timetable?class_id=${edCls}`);
  await shot(d, '4-editor-1366');
  const empties = await d.$$eval('td.tt-empty[data-slot]', t => t.map(x => x.dataset.slot));
  const fulls = await d.$$eval('td.tt-full[data-slot]', t => t.map(x => x.dataset.slot));
  check(fulls.length === edHours && empties.length === 30 - edHours, `القسم: ${edHours} حصة و${30 - edHours} خانات فارغة`);
  // انقل حصة إلى خانة فارغة لا يكون فيها أستاذها مشغولاً
  let moved = null;
  for (const from of fulls) {
    for (const to of empties) {
      await d.dragAndDrop(`td[data-slot="${from}"]`, `td[data-slot="${to}"]`);
      if (!(await d.$('td.conflict'))) { moved = { from, to }; break; }
      await d.dragAndDrop(`td[data-slot="${to}"]`, `td[data-slot="${from}"]`);
    }
    if (moved) break;
  }
  check(!!moved && await d.$eval(`td[data-slot="${moved.from}"]`, e => e.classList.contains('tt-empty')), 'السحب والإفلات ينقل الحصة');
  await d.click(`td[data-slot="${moved.to}"]`);
  await d.click('[data-tt-pin]');
  check(await d.$eval(`td[data-slot="${moved.to}"]`, e => e.classList.contains('pinned')), 'التثبيت');
  await d.click('[data-tt-save]');
  await d.waitForFunction(() => document.querySelector('[data-tt-status]').classList.contains('text-success'));
  const [day, num] = moved.to.split('-');
  const pin = rows(`SELECT subject_id FROM tt_entries WHERE class_id = ${edCls} AND day = ${day} AND num = ${num} AND pinned = 1`);
  check(pin.length === 1, 'الحفظ في الخادم مع التثبيت');
  await d.goto(BASE + '/timetable/generate');
  await d.click('[data-tt-run]');
  await d.waitForSelector('[data-tt-report][data-ms]', { timeout: 60000 });
  const rep2 = await d.$eval('[data-tt-report]', e => ({ ms: +e.dataset.ms, left: +e.dataset.left }));
  console.log(`  ⏱  التوزيع على الحاسوب: ${rep2.ms} ms`);
  await d.click('[data-tt-gsave]');
  await d.waitForFunction(() => document.querySelector('[data-tt-gstatus]').classList.contains('text-success'));
  const still = rows(`SELECT subject_id FROM tt_entries WHERE class_id = ${edCls} AND day = ${day} AND num = ${num} AND pinned = 1`);
  check(rep2.left === 0 && still.length === 1 && still[0].subject_id === pin[0].subject_id, 'إعادة التوزيع تُبقي الحصة المثبتة في مكانها');
  await shot(d, '4-generate-1366');

  // تعذّر الحل: ساعات أكثر من الخانات ⇒ تقرير بما لم يوضع وسببه
  const lastCls = cls[cls.length - 1];
  const sub = rows(`SELECT subject_id FROM tt_entries WHERE class_id = ${lastCls} LIMIT 1`)[0].subject_id;
  sql(`INSERT INTO tt_hours (school_id, class_id, subject_id, hours) VALUES (${demo.id}, ${lastCls}, ${sub}, 9) ON DUPLICATE KEY UPDATE hours = 9`);
  await d.goto(BASE + '/timetable/generate');
  await d.click('[data-tt-run]');
  await d.waitForSelector('[data-tt-report][data-ms]', { timeout: 60000 });
  const txt = await d.textContent('[data-tt-report]');
  check(+(await d.$eval('[data-tt-report]', e => e.dataset.left)) > 0 && (await d.$$('[data-tt-report] li')).length >= 1, 'حل غير كامل: قائمة بما لم يوضع');
  check(/\d+.*\d+/.test(txt), 'مع السبب (عدد الحصص مقابل الخانات)');
  await shot(d, '4-generate-unplaced-1366');
  sql(`DELETE FROM tt_hours WHERE class_id = ${lastCls} AND subject_id = ${sub}`);
  await desk.close();
  await b.close();
  console.log(fail ? `\nFAILED: ${fail} (passed ${ok})` : `\nOK: ${ok} checks passed (timetable e2e)`);
  if (fail) process.exit(1);
})().catch(e => { console.error(e); process.exit(1); });
