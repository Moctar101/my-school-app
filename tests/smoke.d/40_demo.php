<?php
/**
 * المرحلة 2-أ (1-ج): مدرسة العرض وإعادة تعيينها، دون المساس بالمدارس الأخرى.
 * يُستدعى من tests/smoke.php (المتغيرات: $owner $base $schoolId).
 */
declare(strict_types=1);

echo "== 1-ج: مدرسة العرض\n";
$demoPrint = static function (int $sid): array {
    $o = [];
    foreach (['classes', 'students', 'enrollments', 'results', 'payments', 'attendance_students', 'expenses', 'salaries',
                 'employees', 'teacher_assignments', 'users', 'subjects', 'subject_plans'] as $t) {
        $o[$t] = (int) q("SELECT COUNT(*) AS n FROM $t WHERE school_id = ?", [$sid])[0]['n'];
    }
    $o['sum_scores'] = q('SELECT ROUND(SUM(score), 2) AS v FROM results WHERE school_id = ?', [$sid])[0]['v'];
    $o['sum_paid'] = q('SELECT ROUND(SUM(amount), 2) AS v FROM payments WHERE school_id = ?', [$sid])[0]['v'];
    $o['names'] = md5(implode('|', array_column(q('SELECT full_name FROM students WHERE school_id = ? ORDER BY school_number', [$sid]), 'full_name')));
    return $o;
};
$school1Before = $demoPrint($schoolId);
$t0 = microtime(true);
$owner->get('/platform/schools');
$owner->post('/platform/demo', []);
$secs = round(microtime(true) - $t0, 1);
$demo = q('SELECT * FROM schools WHERE is_demo = 1')[0];
$d = $demoPrint((int) $demo['id']);
check(q('SELECT COUNT(DISTINCT e.class_id) AS n FROM results r JOIN enrollments e ON e.id = r.enrollment_id WHERE r.school_id = ?', [$demo['id']])[0]['n'] === 6, 'درجات في الأقسام الستة');
check($d['classes'] === 6 && $d['students'] === 150 && $d['enrollments'] === 150, "6 أقسام و150 تلميذاً مسجلون ({$secs} ث)");
$levels = array_column(q('SELECT level_code FROM classes WHERE school_id = ? ORDER BY id', [$demo['id']]), 'level_code');
check($levels === ['1AF', '3AF', '6AF', '1AC', '3AC', '1AL'], 'الأقسام من الأساسي إلى الثانوي');
check(array_column(q('SELECT DISTINCT term FROM results WHERE school_id = ? ORDER BY term', [$demo['id']]), 'term') == [1, 2], 'درجات فصلين');
$unassigned = (int) q('SELECT COUNT(*) AS n FROM classes c JOIN subject_plans sp ON sp.school_id = c.school_id AND sp.level_code = c.level_code AND COALESCE(sp.series, "") = COALESCE(c.series, "")
    LEFT JOIN teacher_assignments ta ON ta.class_id = c.id AND ta.subject_id = sp.subject_id WHERE c.school_id = ? AND ta.id IS NULL', [$demo['id']])[0]['n'];
check($unassigned === 0 && $d['employees'] >= 10, "كل مادة في كل قسم لها أستاذ ({$d['employees']} موظفاً)");
check($d['attendance_students'] > 50 && $d['expenses'] > 3 && $d['payments'] > 150, 'غيابات ومصاريف ودفعات');
check(q("SELECT COUNT(*) AS n FROM students WHERE school_id = ? AND guardian2_phone IS NOT NULL", [$demo['id']])[0]['n'] > 50, 'وليّا أمر لكثير من التلاميذ');

$pass = q("SELECT setting_value FROM platform_settings WHERE setting_key = 'demo_password'")[0]['setting_value'];
$owner->get('/platform/schools/' . $demo['id']);
check(str_contains($owner->last, $pass) && str_contains($owner->last, 'demo-reset'), 'صفحة المدرسة تعرض بيانات الدخول وزر إعادة التعيين');
$dm = new Client($base);
$dm->get('/login');
$dm->post('/login', ['school_code' => $demo['code'], 'username' => 'admin', 'password' => $pass]);
$dm->get('/payments/unpaid?mode=all');
check(substr_count($dm->last, 'wa.me/') >= 5, 'متأخرون عن الدفع في مدرسة العرض');
foreach (['/', '/students', '/results?class_id=' . q('SELECT id FROM classes WHERE school_id = ? AND level_code = ?', [$demo['id'], '1AC'])[0]['id'],
             '/results/annual', '/attendance', '/payments', '/expenses', '/salaries', '/employees', '/reports/finance'] as $p) {
    $dm->get($p);
}
check(true, 'صفحات مدرسة العرض تعمل');
// تعديلات ثم إعادة تعيين
$cls = q('SELECT id FROM classes WHERE school_id = ? ORDER BY id LIMIT 1', [$demo['id']])[0]['id'];
$dm->get('/students/create');
$dm->post('/students', ['full_name' => 'تلميذ تجريبي', 'gender' => 'male', 'school_number' => '9999', 'class_id' => (string) $cls]);
$pid = q('SELECT id FROM payments WHERE school_id = ? ORDER BY id DESC LIMIT 1', [$demo['id']])[0]['id'];
$dm->get('/payments');
$dm->post('/payments/' . $pid . '/delete', []);
check($demoPrint((int) $demo['id']) !== $d, 'التعديلات طُبّقت');
$owner->post('/platform/schools/' . $demo['id'] . '/demo-reset', []);
check($demoPrint((int) $demo['id']) == $d, 'إعادة التعيين تعيد الحالة الأولى نفسها');
check($demoPrint($schoolId) == $school1Before, 'مدرسة العرض لا تمس المدارس الأخرى');
$dm->get('/', 0);
check($dm->code === 302, 'الجلسات القديمة تنتهي بعد إعادة التعيين (الحسابات أُعيد إنشاؤها)');
$owner->post('/platform/schools/' . $schoolId . '/demo-reset', []);
check(str_contains($owner->follow(), 'لمدرسة العرض فقط') && $demoPrint($schoolId) == $school1Before, 'إعادة التعيين مرفوضة لمدرسة حقيقية');
$owner->post('/platform/demo', []);
check((int) q('SELECT COUNT(*) AS n FROM schools WHERE is_demo = 1')[0]['n'] === 1, 'زر مدرسة العرض لا ينشئ نسخة ثانية');
