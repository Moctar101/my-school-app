<?php
/**
 * المرحلة 2-أ (1-أ): البنية الجديدة — التسجيلات السنوية، المفاتيح الأجنبية، الأرشفة، الدخول برمز المدرسة.
 * يُستدعى من tests/smoke.php (المتغيرات: $admin $acc $surv $owner $students $enr $college $primary $schoolId $base).
 */
declare(strict_types=1);

echo "== 2-أ: الدخول برمز المدرسة\n";
$cnt = static fn(string $sql, array $p = []) => (int) array_values(q($sql, $p)[0])[0];
check(q('SELECT code FROM schools WHERE id = ?', [$schoolId])[0]['code'] === 'najah', 'رمز المدرسة محفوظ');
// مدرسة ثانية بنفس اسم المستخدم «admin»: مسموح لأن الاسم فريد داخل المدرسة فقط
$other = new Client($base);
$other->get('/register');
$other->post('/register', ['school_name' => 'مدرسة الفلاح', 'stage' => 'primary', 'city' => 'روصو', 'phone' => '22111111', 'school_code' => 'falah',
    'full_name' => 'مدير الفلاح', 'username' => 'admin', 'password' => 'Falah2026xx', 'password_confirmation' => 'Falah2026xx', 'terms' => '1']);
check($cnt("SELECT COUNT(*) FROM users WHERE username = 'admin'") === 2, 'اسم المستخدم نفسه في مدرستين');
$other->post('/register', ['school_name' => 'مدرسة أخرى', 'stage' => 'primary', 'city' => 'روصو', 'phone' => '22111112', 'school_code' => 'falah',
    'full_name' => 'مدير', 'username' => 'boss', 'password' => 'Falah2026xx', 'password_confirmation' => 'Falah2026xx', 'terms' => '1']);
$other->follow();
check(str_contains($other->last, 'رمز المدرسة مستعمل'), 'رمز مدرسة مكرر مرفوض');
$other->get('/login');
$other->post('/login', ['school_code' => 'falah', 'username' => 'admin', 'password' => 'Madrasa2026x'], 0);
check(str_contains((string) $other->location, '/login'), 'كلمة مرور مدرسة أخرى لا تفتح هذه');
$other->post('/login', ['school_code' => 'falah', 'username' => 'admin', 'password' => 'Falah2026xx']);
$other->get('/');
check(str_contains($other->last, 'مدرسة الفلاح') && !str_contains($other->last, 'النجاح'), 'الدخول برمز «falah» يفتح مدرسة الفلاح فقط');
$other->get('/login', 302);
$x = new Client($base);
$x->get('/login?school=najah');
check(str_contains($x->last, 'value="najah"'), 'رابط ?school= يملأ رمز المدرسة');
$x->post('/login', ['school_code' => '', 'username' => 'admin', 'password' => 'Madrasa2026x'], 0);
check(str_contains((string) $x->location, '/login'), 'بلا رمز مدرسة: لا دخول لحساب مدرسة');

echo "== 2-أ: الفصول أرقام والمفاتيح الأجنبية\n";
check($cnt('SELECT COUNT(*) FROM results WHERE term NOT IN (1,2,3)') === 0 && $cnt('SELECT COUNT(*) FROM results') > 0, 'الفصل مخزّن 1/2/3');
$fails = 0;
foreach ([
    // دفعة على تسجيل من مدرسة أخرى (مفتاح مركّب school_id + enrollment_id)
    ['INSERT INTO payments (school_id, enrollment_id, amount, paid_at) VALUES (?, ?, 100, CURDATE())', [$schoolId + 1, $enr[$students[0]]]],
    // تسجيل في قسم غير موجود
    ['INSERT INTO enrollments (school_id, student_id, school_year_id, class_id) VALUES (?, ?, 999999, 999999)', [$schoolId, $students[0]]],
    // نتيجة لمادة غير موجودة
    ["INSERT INTO results (school_id, enrollment_id, subject_id, term, exam_type, score) VALUES (?, ?, 999999, 1, 'امتحان', 10)", [$schoolId, $enr[$students[0]]]],
    // فصل رابع
    ["INSERT INTO results (school_id, enrollment_id, subject_id, term, exam_type, score) VALUES (?, ?, ?, 4, 'امتحان', 10)", [$schoolId, $enr[$students[0]], $plan[0]['id']]],
] as [$sql, $p]) {
    try {
        q($sql, $p);
    } catch (PDOException) {
        $fails++;
    }
}
check($fails === 4, 'القاعدة ترفض: ربطاً بين مدرستين، وقسماً/مادة غير موجودين، وفصلاً رابعاً');
try {
    q('DELETE FROM students WHERE id = ?', [$students[0]]);
    $blocked = false;
} catch (PDOException) {
    $blocked = true;
}
check($blocked, 'القاعدة تمنع حذف تلميذ له دفعات (RESTRICT)');

echo "== 2-أ: الأرشفة والحذف النهائي\n";
$admin->get('/students/' . $students[0]);
$admin->post('/students/' . $students[0] . '/archive', ['reason' => 'انتقل']);
$admin->follow();
check(q('SELECT archived_at FROM students WHERE id = ?', [$students[0]])[0]['archived_at'] !== null, 'أرشفة تلميذ');
$admin->get('/students');
check(!str_contains($admin->last, 'أحمد ولد محمد'), 'المؤرشف يختفي من القائمة');
$admin->get('/students?status=archived');
check(str_contains($admin->last, 'أحمد ولد محمد'), 'ويظهر في «المؤرشفون»');
$admin->get('/students/' . $students[0]);
check(str_contains($admin->last, 'استرجاع') && !str_contains($admin->last, 'حذف نهائي'), 'لا حذف نهائي قبل انقضاء المدة');
q("UPDATE settings SET setting_value = '0' WHERE school_id = ? AND setting_key = 'purge_after_days'", [$schoolId]);
q("INSERT IGNORE INTO settings (school_id, setting_key, setting_value) VALUES (?, 'purge_after_days', '0')", [$schoolId]);
$admin->post('/students/' . $students[0] . '/delete', []);
check($cnt('SELECT COUNT(*) FROM students WHERE id = ?', [$students[0]]) === 1 && str_contains($admin->follow(), 'دفعة'), 'تلميذ له دفعات يبقى مؤرشفاً');
$admin->post('/students/' . $students[0] . '/restore', []);
check(q('SELECT archived_at FROM students WHERE id = ?', [$students[0]])[0]['archived_at'] === null, 'استرجاع المؤرشف');
// تلميذ بلا دفعات: أرشفة ثم حذف نهائي (التسجيل والغياب والدرجات تُحذف معه)
$admin->post('/students', ['full_name' => 'تلميذ مؤقت', 'gender' => 'male', 'school_number' => '999', 'class_id' => (string) $primary['id']]);
$tmp = (int) q("SELECT id FROM students WHERE full_name = 'تلميذ مؤقت'")[0]['id'];
$admin->post('/students/' . $tmp . '/archive', []);
$admin->post('/students/' . $tmp . '/delete', []);
check($cnt('SELECT COUNT(*) FROM students WHERE id = ?', [$tmp]) === 0 && $cnt('SELECT COUNT(*) FROM enrollments WHERE student_id = ?', [$tmp]) === 0,
    'حذف نهائي لمؤرشف بلا دفعات مع تسجيلاته');
q("UPDATE settings SET setting_value = '30' WHERE school_id = ? AND setting_key = 'purge_after_days'", [$schoolId]);

echo "== 2-أ: الترحيل إلى سنة جديدة = تسجيل جديد\n";
$curYear = (int) q('SELECT school_year_id FROM classes WHERE id = ?', [$college['id']])[0]['school_year_id'];
$start = (int) q('SELECT start_year FROM school_years WHERE id = ?', [$curYear])[0]['start_year'] + 1;
$admin->post('/years', ['name' => $start . '-' . ($start + 1), 'start_year' => (string) $start, 'copy_classes_from' => (string) $curYear]);
$next = (int) q('SELECT id FROM school_years WHERE school_id = ? AND start_year = ?', [$schoolId, $start])[0]['id'];
check((int) q("SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = 'current_year_id'", [$schoolId])[0]['setting_value'] === $curYear,
    'إضافة سنة جديدة لا تغيّر السنة الحالية');
$to = (int) q("SELECT id FROM classes WHERE school_year_id = ? AND level_code = '2AC' LIMIT 1", [$next])[0]['id'];
$before = $cnt('SELECT COUNT(*) FROM enrollments WHERE school_id = ?', [$schoolId]);
$admin->post('/classes/' . $college['id'] . '/move', ['target_class_id' => $to, 'who' => 'passed']);
$admin->follow();
$e3 = q('SELECT e.*, y.start_year FROM enrollments e JOIN school_years y ON y.id = e.school_year_id WHERE e.student_id = ? ORDER BY y.start_year', [$students[3]]);
check(count($e3) === 2 && (int) $e3[1]['class_id'] === $to, 'الترحيل أنشأ تسجيلاً جديداً في السنة التالية');
check($e3[0]['decision'] === 'pass' && $e3[0]['annual_avg'] !== null, 'قرار السنة الماضية ومعدلها محفوظان في تسجيلها');
check($cnt('SELECT COUNT(*) FROM results WHERE enrollment_id = ?', [$e3[0]['id']]) > 0 && (int) $e3[0]['class_id'] === (int) $college['id'],
    'درجات السنة الماضية باقية على قسمها');
check($cnt('SELECT COUNT(*) FROM enrollments WHERE school_id = ?', [$schoolId]) === $before + 2, 'تسجيل واحد جديد لكل ناجح');
$admin->get('/results/transcript/' . $students[3] . '?year_id=' . $curYear . '&term=3');
check(str_contains($admin->last, 'ينتقل') || str_contains($admin->last, 'تنتقل'), 'كشف السنة الماضية متاح بعد الترحيل');
// المحاسب لا يسجل دفعة لتلميذ غير مسجل في السنة الحالية (السنة الحالية لم تتغير بعد)
$acc->get('/payments/create?student_id=' . $students[3]);
check(str_contains($acc->last, 'name="months[]"'), 'الدفع ما زال على تسجيل السنة الحالية');

echo "== 2-أ: رمز المدرسة في لوحة المالك وصفحة المستخدمين\n";
$admin->get('/users');
check(str_contains($admin->last, '>najah<') && str_contains($admin->last, '/s/najah'), 'صفحة المستخدمين تعرض رمز المدرسة ورابط الدخول');
$fid = (int) q("SELECT id FROM schools WHERE code = 'falah'")[0]['id'];
$owner->get('/platform/schools/' . $fid);
$sf = ['name' => 'مدرسة الفلاح', 'stage' => 'primary', 'city' => 'روصو', 'phone' => '22111111'];
$owner->post('/platform/schools/' . $fid, $sf + ['code' => 'najah']);
check(q('SELECT code FROM schools WHERE id = ?', [$fid])[0]['code'] === 'falah', 'المالك لا يعطي رمزاً مستعملاً لمدرسة أخرى');
$owner->post('/platform/schools/' . $fid, $sf + ['code' => 'falah-2']);
check(q('SELECT code FROM schools WHERE id = ?', [$fid])[0]['code'] === 'falah-2', 'المالك يغيّر رمز المدرسة');
$owner->post('/platform/schools/' . $fid, $sf + ['code' => 'falah']);
