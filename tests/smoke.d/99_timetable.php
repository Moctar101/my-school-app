<?php
/**
 * 2-ب (4): جدول الحصص — ترقية v14، الأيام والأوقات، الحصص الأسبوعية، التفرغ، الحفظ مع كشف التعارض،
 * التوزيع الآلي (الحفظ والتحقق في الخادم)، الطباعة، جدول الأستاذ، واختيار الحصة الجارية في «غياب الحصة».
 * المتغيرات: $admin $surv $acc $college $schoolId $base $emp1 $emp2 $subA $subB
 */
declare(strict_types=1);

echo "== 2-ب (4): الترقية v14\n";
$ttTables = ['tt_periods', 'tt_unavailable', 'tt_hours', 'tt_entries'];
$have = array_column(q("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'tt\\_%'"), 't');
check(!array_diff($ttTables, $have), 'جداول tt_* موجودة');
$marker = dirname(__DIR__, 2) . '/storage/cache/schema_version';
pdo()->exec('DROP TABLE IF EXISTS tt_entries');
file_put_contents($marker, '13');
$admin->get('/');
check((bool) q("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tt_entries'"), 'v14 تعيد إنشاء الجدول الناقص');

echo "== 2-ب (4): الصلاحيات\n";
$admin->get('/timetable');
check(str_contains($admin->last, 'data-tt-editor') && str_contains($admin->last, 'id="tt-data"') && str_contains($admin->last, 'js/timetable.js'), 'صفحة المحرر مع البيانات والسكربت');
$surv->get('/timetable/generate');
check(str_contains($surv->last, 'data-tt-generator'), 'المراقب يصل إلى التوزيع الآلي');
$acc->get('/timetable', 403);
check(true, 'المحاسب = 403');

echo "== 2-ب (4): الأيام والأوقات\n";
$admin->post('/timetable/setup', ['days' => ['1', '2'], 'start' => ['08:00', '08:30'], 'end' => ['09:00', '09:30']]);
check(str_contains($admin->follow(), 'class="alert alert-danger') || str_contains($admin->last, 'alert-danger'), 'حصتان متداخلتان مرفوضتان');
$admin->post('/timetable/setup', ['days' => [], 'start' => ['08:00'], 'end' => ['09:00']]);
$admin->follow();
check(str_contains($admin->last, 'alert-danger'), 'بلا أيام مرفوض');
// كل الأيام، وحصة أولى تبدأ منتصف الليل حتى تكون «جارية» دائماً في اختبار الأستاذ
$admin->post('/timetable/setup', ['days' => ['1', '2', '3', '4', '5', '6', '7'], 'start' => ['00:00', '12:00', '', ''], 'end' => ['12:00', '23:59', '', '']]);
$p = q('SELECT num, start_time FROM tt_periods WHERE school_id = ? ORDER BY num', [$schoolId]);
check(count($p) === 2 && substr((string) $p[0]['start_time'], 0, 5) === '00:00', 'حفظ حصتين، والفارغة تُهمل');
check(q("SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = 'tt_days'", [$schoolId])[0]['setting_value'] === '1,2,3,4,5,6,7', 'حفظ الأيام');

$payload = static function (string $html): array {
    preg_match('#<script type="application/json" id="tt-data">(.*?)</script>#s', $html, $m);
    return json_decode($m[1] ?? '{}', true) ?: [];
};
$admin->get('/timetable?class_id=' . $college['id']);
$P = $payload($admin->last);
check(count($P['days'] ?? []) === 7 && count($P['periods'] ?? []) === 2 && count($P['classes'] ?? []) >= 12, 'البيانات: 7 أيام وحصتان وكل الأقسام');
$colLessons = array_values(array_filter($P['lessons'], static fn($l) => $l['class_id'] === (int) $college['id']));
$byS = array_column($colLessons, null, 'subject_id');
check(($byS[$subA]['teacher_id'] ?? 0) === $emp1 && ($byS[$subB]['teacher_id'] ?? 0) === $emp2, 'الأستاذ يُؤخذ من الإسناد');

echo "== 2-ب (4): الحصص الأسبوعية\n";
$admin->post('/timetable/hours', ['class_id' => $college['id'], 'hours' => [$subA => '1', $subB => (string) $byS[$subB]['hours']]]);
check(q('SELECT hours FROM tt_hours WHERE class_id = ? AND subject_id = ?', [$college['id'], $subA])[0]['hours'] == 1
    && !q('SELECT 1 FROM tt_hours WHERE class_id = ? AND subject_id = ?', [$college['id'], $subB]), 'القيمة المخصصة تُحفظ، والافتراضية لا تُخزَّن');
$admin->get('/timetable/hours?class_id=' . $college['id']);
check(str_contains($admin->last, 'name="hours[' . $subA . ']"'), 'صفحة الحصص الأسبوعية');

echo "== 2-ب (4): الحفظ وكشف التعارض في الخادم\n";
$today = (int) date('N');
$other = (int) q("SELECT id FROM classes WHERE school_id = ? AND level_code = '3AC' LIMIT 1", [$schoolId])[0]['id'];
$otherSub = (int) array_values(array_filter($P['lessons'], static fn($l) => $l['class_id'] === $other))[0]['subject_id'];
q('DELETE FROM teacher_assignments WHERE class_id = ? AND subject_id = ?', [$other, $otherSub]);
q('INSERT INTO teacher_assignments (school_id, employee_id, class_id, subject_id) VALUES (?, ?, ?, ?)', [$schoolId, $emp1, $other, $otherSub]);
$save = static fn(int $cid, array $rows, int $code = 200) => $admin->postJson('/timetable/save', ['class_id' => (string) $cid, 'data' => json_encode($rows)], $code);

$r = $save((int) $college['id'], [['day' => $today, 'num' => 1, 'subject_id' => $subA, 'pinned' => 1], ['day' => $today, 'num' => 2, 'subject_id' => $subB]]);
check(($r['ok'] ?? false) && count(q('SELECT id FROM tt_entries WHERE class_id = ?', [$college['id']])) === 2, 'حفظ حصتين للقسم');
check((int) q('SELECT employee_id FROM tt_entries WHERE class_id = ? AND subject_id = ?', [$college['id'], $subA])[0]['employee_id'] === $emp1
    && (int) q('SELECT pinned FROM tt_entries WHERE class_id = ? AND subject_id = ?', [$college['id'], $subA])[0]['pinned'] === 1, 'الأستاذ والتثبيت محفوظان');
$r = $save($other, [['day' => $today, 'num' => 1, 'subject_id' => $otherSub]], 422);
check(!($r['ok'] ?? true) && str_contains(implode(' ', $r['errors']), 'الأستاذ عبد الله'), 'الأستاذ مشغول في قسم آخر = رفض'); // i18n-data
$r = $save((int) $college['id'], [['day' => $today, 'num' => 1, 'subject_id' => $subA], ['day' => $today, 'num' => 1, 'subject_id' => $subB]], 422);
check(!($r['ok'] ?? true), 'حصتان في الخانة نفسها = رفض');
$r = $save((int) $college['id'], [['day' => $today, 'num' => 1, 'subject_id' => $subA], ['day' => ($today % 7) + 1, 'num' => 1, 'subject_id' => $subA]], 422);
check(!($r['ok'] ?? true), 'تجاوز الحصص الأسبوعية = رفض');
$r = $save((int) $college['id'], [['day' => 9, 'num' => 1, 'subject_id' => $subA]], 422);
check(!($r['ok'] ?? true), 'خانة غير موجودة = رفض');
$foreignClass = (int) (q('SELECT id FROM classes WHERE school_id <> ? LIMIT 1', [$schoolId])[0]['id'] ?? 0);
$r = $save($foreignClass, [], 422);
check(!($r['ok'] ?? true), 'قسم مدرسة أخرى = رفض');
check(count(q('SELECT id FROM tt_entries WHERE class_id = ?', [$college['id']])) === 2, 'الرفض لا يغيّر المحفوظ');

echo "== 2-ب (4): التفرغ\n";
$admin->post('/timetable/availability', ['employee_id' => (string) $emp2, 'off' => [$today . '-2', '9-9']]);
$admin->follow();
check(count(q('SELECT id FROM tt_unavailable WHERE employee_id = ?', [$emp2])) === 1 && str_contains($admin->last, 'alert-warning'),
    'حفظ عدم التفرغ (والخانة غير الصالحة تُهمل) مع تنبيه بحصة مسجلة فيه');
$r = $save((int) $college['id'], [['day' => $today, 'num' => 1, 'subject_id' => $subA, 'pinned' => 1], ['day' => $today, 'num' => 2, 'subject_id' => $subB]], 422);
check(!($r['ok'] ?? true) && str_contains(implode(' ', $r['errors']), 'الأستاذة خديجة'), 'حصة في وقت عدم التفرغ = رفض'); // i18n-data
$admin->post('/timetable/availability', ['employee_id' => (string) $emp2, 'off' => []]);
$admin->get('/timetable/availability?employee_id=' . $emp1);
check(str_contains($admin->last, 'name="off[]"'), 'صفحة التفرغ');

echo "== 2-ب (4): حفظ ناتج التوزيع الآلي\n";
$gen = static fn(array $rows, int $code = 200) => $admin->postJson('/timetable/generate', ['data' => json_encode($rows)], $code);
$r = $gen([['class_id' => (int) $college['id'], 'day' => $today, 'num' => 1, 'subject_id' => $subA], ['class_id' => $other, 'day' => $today, 'num' => 1, 'subject_id' => $otherSub]], 422);
check(!($r['ok'] ?? true), 'التوزيع: الأستاذ في قسمين في الوقت نفسه = رفض');
$r = $gen([['class_id' => (int) $college['id'], 'day' => $today, 'num' => 1, 'subject_id' => $subA, 'pinned' => 1],
    ['class_id' => (int) $college['id'], 'day' => $today, 'num' => 2, 'subject_id' => $subB],
    ['class_id' => $other, 'day' => ($today % 7) + 1, 'num' => 2, 'subject_id' => $otherSub]]);
check(($r['ok'] ?? false) && count(q('SELECT id FROM tt_entries WHERE school_id = ?', [$schoolId])) === 3, 'التوزيع يحفظ كل الأقسام دفعة واحدة');

echo "== 2-ب (4): الطباعة\n";
$admin->get('/timetable/print?class_id=' . $college['id']);
check(str_contains($admin->last, 'tt-sheet') && substr_count($admin->last, 'class="tt-full') === 2 && str_contains($admin->last, $college['name']), 'طباعة جدول القسم');
$admin->get('/timetable/print?employee_id=' . $emp1);
check(substr_count($admin->last, 'class="tt-full') === 2 && str_contains($admin->last, $college['name']), 'طباعة جدول الأستاذ (قسمان)');
$admin->get('/timetable/print?all=classes');
check(substr_count($admin->last, 'tt-sheet') === count($P['classes']) && str_contains($admin->last, 'page-break'), 'طباعة كل الأقسام: صفحة لكل قسم');
$admin->get('/timetable/print?all=teachers');
check(substr_count($admin->last, 'tt-sheet') >= 2, 'طباعة كل الأساتذة');

echo "== 2-ب (4): الأستاذ\n";
$tc = new Client($base);
$tc->get('/login');
$tc->post('/login', ['school_code' => 'najah', 'username' => 'prof.a', 'password' => 'Ustadh2026x']);
$tc->get('/teacher/timetable');
check(substr_count($tc->last, 'class="tt-full') === 2 && str_contains($tc->last, 'tt-now'), 'الأستاذ يرى جدوله الأسبوعي والحصة الجارية مميزة');
$tc->get('/timetable', 403);
check(true, 'الأستاذ لا يصل إلى المحرر (403)');
$tc->get('/teacher/attendance');
check(str_contains($tc->last, 'data-tt-now') && str_contains($tc->last, '<option value="s1" selected'), '«غياب الحصة»: القسم والحصة من الجدول تلقائياً');
check(preg_match('#name="a"[^>]*>.*?<option value="(\d+)" selected#s', $tc->last, $m) === 1
    && (int) $m[1] === (int) q('SELECT id FROM teacher_assignments WHERE class_id = ? AND subject_id = ?', [$college['id'], $subA])[0]['id'], 'الإسناد المختار = قسم الحصة الجارية');
$tc->get('/teacher/attendance?period=s2');
check(!str_contains($tc->last, 'data-tt-now') && str_contains($tc->last, '<option value="s2" selected'), 'الاختيار الصريح يتقدّم على الجدول');
$tc->get('/teacher/timetable?print=1');
check(str_contains($tc->last, 'tt-sheet'), 'الأستاذ يطبع جدوله');

echo "== 2-ب (4): الحذف بتغيير الأوقات\n";
$admin->post('/timetable/setup', ['days' => ['1', '2', '3', '4', '5', '6', '7'], 'start' => ['00:00'], 'end' => ['12:00']]);
check(count(q('SELECT id FROM tt_entries WHERE school_id = ?', [$schoolId])) === 1, 'حذف حصة ⇒ تُحذف الحصص المسجلة فيها');
