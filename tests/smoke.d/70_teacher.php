<?php
/**
 * 2-4: دور الأستاذ — الإسناد، مساحة الأستاذ، غياب الحصة مع واتساب، الدرجات، قفل النقاط، والصلاحيات (403).
 * المتغيرات: $admin $surv $acc $students $enr $college $primary $plan $schoolId $base
 */
declare(strict_types=1);

echo "== 2-4: حسابات الأساتذة والإسناد\n";
foreach (['الأستاذ عبد الله' => 'رياضيات', 'الأستاذة خديجة' => 'عربية'] as $n => $spec) {
    $admin->post('/employees', ['full_name' => $n, 'phone' => '36111111', 'role' => 'teacher', 'specialty' => $spec, 'status' => 'active',
        'salary_type' => 'monthly', 'salary_amount' => '20000']);
}
$emp1 = (int) q("SELECT id FROM employees WHERE school_id = ? AND full_name = 'الأستاذ عبد الله'", [$schoolId])[0]['id'];
$emp2 = (int) q("SELECT id FROM employees WHERE school_id = ? AND full_name = 'الأستاذة خديجة'", [$schoolId])[0]['id'];
$admin->post('/users', ['username' => 'prof.a', 'full_name' => 'عبد الله', 'role_id' => '4', 'password' => 'Ustadh2026x']);
check(str_contains($admin->follow(), 'اختر ملف الأستاذ') && !q("SELECT id FROM users WHERE username = 'prof.a'"), 'حساب أستاذ بلا ملف موظف مرفوض');
$admin->post('/users', ['username' => 'prof.a', 'full_name' => 'عبد الله', 'role_id' => '4', 'employee_id' => (string) $emp1, 'password' => 'Ustadh2026x']);
$admin->post('/users', ['username' => 'prof.b', 'full_name' => 'خديجة', 'role_id' => '4', 'employee_id' => (string) $emp2, 'password' => 'Ustadha2026x']);
$admin->post('/users', ['username' => 'prof.c', 'full_name' => 'تكرار', 'role_id' => '4', 'employee_id' => (string) $emp1, 'password' => 'Ustadh2026y']);
check(str_contains($admin->follow(), 'حساب بالفعل'), 'حساب ثانٍ لنفس الأستاذ مرفوض');
check(count(q('SELECT id FROM users WHERE school_id = ? AND role_id = 4', [$schoolId])) === 2, 'حسابا أستاذين مرتبطان بملفيهما');

$subA = (int) $plan[0]['id'];   // للأستاذ 1
$subB = (int) $plan[1]['id'];   // للأستاذة 2
$admin->get('/teachers?class_id=' . $college['id']);
check(str_contains($admin->last, 'name="teacher[' . $subA . ']"'), 'صفحة الإسناد تعرض مواد القسم');
$admin->post('/teachers/assign', ['class_id' => $college['id'], 'teacher' => [$subA => (string) $emp1, $subB => (string) $emp2]]);
check(count(q('SELECT id FROM teacher_assignments WHERE class_id = ?', [$college['id']])) === 2, 'إسناد مادتين لأستاذين');
$asgA = (int) q('SELECT id FROM teacher_assignments WHERE class_id = ? AND subject_id = ?', [$college['id'], $subA])[0]['id'];
$asgB = (int) q('SELECT id FROM teacher_assignments WHERE class_id = ? AND subject_id = ?', [$college['id'], $subB])[0]['id'];
$surv->get('/teachers', 403);
check(true, 'الإسناد للمدير فقط (المراقب 403)');

$t1 = new Client($base);
$t1->get('/login');
$t1->post('/login', ['school_code' => 'najah', 'username' => 'prof.a', 'password' => 'Ustadh2026x']);
$t1->get('/', 0);
check($t1->code === 302 && str_contains((string) $t1->location, '/teacher'), 'الأستاذ يُوجَّه من الرئيسية إلى مساحته');
$t1->get('/teacher');
check(str_contains($t1->last, $college['name']) && str_contains($t1->last, 'a=' . $asgA) && !str_contains($t1->last, 'a=' . $asgB), 'مساحة الأستاذ: إسناده فقط');
check(!str_contains($t1->last, '/payments') && !str_contains($t1->last, '/students'), 'القائمة لا تعرض المالية ولا التلاميذ');

echo "== 2-4: الأستاذ ← صفحات المدير والمحاسب = 403\n";
$sid0 = $students[2];
$denied = ['/students', '/students/' . $sid0, '/students/' . $sid0 . '/statement', '/students/export', '/api/students?q=a', '/classes', '/subjects',
    '/payments', '/payments/unpaid', '/payments/journal', '/payments/create', '/expenses', '/salaries', '/reports/finance', '/employees',
    '/users', '/settings', '/audit', '/teachers', '/results', '/results/entry', '/results/annual', '/results/log', '/results/transcript/' . $sid0,
    '/attendance', '/attendance/roll', '/attendance/report', '/attendance/staff', '/subscription', '/platform'];
$bad = [];
foreach ($denied as $u) {
    $t1->get($u, 0);
    if ($t1->code !== 403) {
        $bad[] = "$u={$t1->code}";
    }
}
check(!$bad, 'كل صفحات الإدارة والمالية 403 للأستاذ' . ($bad ? ': ' . implode(' ', $bad) : ''));
$t1->get('/teacher');
$posts = ['/payments' => ['student_id' => $sid0], '/expenses' => ['amount' => '1'], '/results/entry' => ['class_id' => $college['id']],
    '/attendance/roll' => ['class_id' => $college['id']], '/users' => ['username' => 'x'], '/settings' => [], '/teachers/locks' => ['lock' => [1 => '']]];
$bad = [];
foreach ($posts as $u => $data) {
    $t1->post($u, $data, 0);
    if ($t1->code !== 403) {
        $bad[] = "$u={$t1->code}";
    }
}
check(!$bad, 'كل طلبات التعديل الإدارية والمالية 403 للأستاذ' . ($bad ? ': ' . implode(' ', $bad) : ''));
$t1->get('/profile');
check(true, 'الأستاذ يصل إلى «حسابي»');

echo "== 2-4: الأستاذ ← مادة أو قسم أستاذ آخر = 403\n";
$t1->get('/teacher/grades?class_id=' . $college['id'] . '&subject_id=' . $subB, 403);
$t1->get('/teacher/grades?a=' . $asgB, 403);
$t1->get('/teacher/attendance?class_id=' . $college['id'] . '&subject_id=' . $subB, 403);
$t1->get('/teacher/grades?class_id=' . $primary['id'], 403);
$t1->get('/teacher/attendance?class_id=' . $primary['id'], 403);
check(true, 'عرض مادة/قسم غير مسند: 403');
$active = array_column(q('SELECT e.id, e.student_id FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.class_id = ? AND s.archived_at IS NULL ORDER BY s.full_name', [$college['id']]), 'id', 'student_id');
$e1 = (int) array_values($active)[0];
$t1->get('/teacher');
$t1->post('/teacher/grades', ['class_id' => $college['id'], 'subject_id' => $subB, 'term' => '3', 'score' => ['فرض1' => [$e1 => '19']]], 403);
$t1->post('/teacher/attendance', ['class_id' => $primary['id'], 'subject_id' => $subA, 'date' => date('Y-m-d'), 'period' => 'اليوم كاملاً'], 403);
check(!q('SELECT id FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = 3', [$e1, $subB]), 'حفظ درجات مادة أستاذ آخر: 403 ولا شيء يُحفظ');

echo "== 2-4: درجات الأستاذ وقفل النقاط\n";
$t1->get('/teacher/grades?a=' . $asgA . '&term=3');
check(str_contains($t1->last, 'name="score[فرض1][' . $e1 . ']"') && !str_contains($t1->last, 'guardian') && !str_contains($t1->last, '4600000'), 'جدول الدرجات للأستاذ دون بيانات الأولياء');
$grade = ['class_id' => $college['id'], 'subject_id' => $subA, 'term' => '3'];
$t1->post('/teacher/grades', $grade + ['score' => ['فرض1' => [$e1 => '13'], 'امتحان' => [$e1 => '15']]]);
$val = static fn(string $ev) => q('SELECT score FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = 3 AND exam_type = ?', [$e1, $subA, $ev])[0]['score'] ?? null;
check((float) $val('فرض1') === 13.0 && (float) $val('امتحان') === 15.0, 'الأستاذ يحفظ درجات مادته');
check((int) q("SELECT user_id FROM grade_log WHERE enrollment_id = ? AND subject_id = ? ORDER BY id DESC LIMIT 1", [$e1, $subA])[0]['user_id']
    === (int) q("SELECT id FROM users WHERE username = 'prof.a' AND school_id = ?", [$schoolId])[0]['id'], 'سجل النقاط يذكر الأستاذ');

$admin->post('/teachers/locks', ['lock' => [1 => '', 2 => '', 3 => date('Y-m-d', strtotime('-1 day'))]]);
check(q("SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = 'grade_lock_3'", [$schoolId])[0]['setting_value'] === date('Y-m-d', strtotime('-1 day')), 'المدير يحدد تاريخ قفل الفصل الثالث');
$t1->get('/teacher/grades?a=' . $asgA . '&term=3');
check(str_contains($t1->last, 'أُقفلت نقاط الفصل') && str_contains($t1->last, ' disabled'), 'بعد التاريخ: الخانات مقفلة مع رسالة');
$t1->post('/teacher/grades', $grade + ['score' => ['فرض1' => [$e1 => '20']]]);
check((float) $val('فرض1') === 13.0 && str_contains($t1->follow(), 'مقفلة'), 'بعد القفل: لا يحفظ الأستاذ شيئاً');
$surv->post('/results/entry', $grade + ['score' => ['فرض2' => [$e1 => '11']]]);
check((float) $val('فرض2') === 11.0, 'القفل لا يمس المراقب والمدير');

$admin->post('/teachers/assignments/' . $asgA . '/unlock', ['hours' => '24']);
$until = q('SELECT unlocked_until FROM teacher_assignments WHERE id = ?', [$asgA])[0]['unlocked_until'];
check($until !== null && strtotime($until) > time() + 23 * 3600, 'المدير يمنح إذناً 24 ساعة');
$t1->post('/teacher/grades', $grade + ['score' => ['فرض1' => [$e1 => '17']]]);
check((float) $val('فرض1') === 17.0, 'بالإذن: الأستاذ يعدّل بعد القفل');
$t2 = new Client($base);
$t2->get('/login');
$t2->post('/login', ['school_code' => 'najah', 'username' => 'prof.b', 'password' => 'Ustadha2026x']);
$t2->get('/teacher');
$t2->post('/teacher/grades', ['class_id' => $college['id'], 'subject_id' => $subB, 'term' => '3', 'score' => ['فرض1' => [$e1 => '9']]]);
check(!q('SELECT id FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = 3', [$e1, $subB]), 'الإذن يخص الإسناد وحده: الأستاذة الأخرى ما زالت مقفلة');
$admin->post('/teachers/assignments/' . $asgA . '/unlock', ['hours' => '0']);
$t1->post('/teacher/grades', $grade + ['score' => ['فرض1' => [$e1 => '5']]]);
check((float) $val('فرض1') === 17.0, 'سحب الإذن يعيد القفل');
$admin->post('/teachers/locks', ['lock' => [1 => '', 2 => '', 3 => '']]);
$t1->post('/teacher/grades', $grade + ['score' => ['فرض1' => [$e1 => ''], 'فرض2' => [$e1 => ''], 'امتحان' => [$e1 => '']]]);

echo "== 2-4: غياب الحصة وواتساب الولي\n";
$ids = array_keys($active);
[$abs, $pres] = [$ids[0], $ids[1]];
$phones = array_column(q('SELECT id, guardian_phone FROM students WHERE id IN (?, ?)', [$abs, $pres]), 'guardian_phone', 'id');
$t1->get('/teacher/attendance?a=' . $asgA);
check(str_contains($t1->last, 'الحصة 1') && !str_contains($t1->last, '<option>اليوم كاملاً') && !str_contains($t1->last, $phones[$abs]) && !str_contains($t1->last, $phones[$pres]),
    'نموذج الحصة: حصص فقط ولا هواتف قبل الحفظ');
$roll = ['class_id' => $college['id'], 'subject_id' => $subA, 'date' => date('Y-m-d'), 'period' => 'الحصة 2'];
$t1->post('/teacher/attendance', $roll + ['status' => [$abs => 'absent', $pres => 'excused']]);
$rows = q('SELECT e.student_id, a.status, a.subject_id, a.recorded_by FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id
           WHERE e.class_id = ? AND a.date = ? AND a.period = ?', [$college['id'], date('Y-m-d'), 'الحصة 2']);
$by = array_column($rows, null, 'student_id');
check(count($rows) === 2 && $by[$abs]['status'] === 'absent' && (int) $by[$abs]['subject_id'] === $subA, 'الحصة محفوظة بمادة الأستاذ');
check($by[$pres]['status'] === 'absent', '«مبرر» ليس للأستاذ (يُحفظ غياباً)');
$t1->post('/teacher/attendance', $roll + ['status' => [$abs => 'absent']]);
$t1->follow();
check(str_contains($t1->last, 'wa.me/222' . $phones[$abs]) && !str_contains($t1->last, (string) $phones[$pres]), 'بعد الحفظ: رابط واتساب لولي الغائب فقط، وهاتف ولي الحاضر لا يظهر');
// المراقب يبرر الغياب ⇒ الأستاذ لا يغيّره
$surv->post('/attendance/roll', ['class_id' => $college['id'], 'date' => date('Y-m-d'), 'period' => 'الحصة 2', 'subject_id' => $subA, 'status' => [$abs => 'excused']]);
$t1->post('/teacher/attendance', $roll + ['status' => [$abs => 'present']]);
check(q('SELECT a.status FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id WHERE e.student_id = ? AND a.period = ? AND a.date = ?',
    [$abs, 'الحصة 2', date('Y-m-d')])[0]['status'] === 'excused', 'الغياب المبرر من الإدارة يبقى كما هو');
$t1->post('/teacher/attendance', array_merge($roll, ['date' => date('Y-m-d', strtotime('+1 day'))]));
check(str_contains($t1->follow(), 'الأيام السبعة'), 'لا تسجيل في تاريخ مستقبلي');
$t1->get('/teacher');
check(str_contains($t1->last, 'الحصة 2'), 'حصص اليوم في مساحة الأستاذ');

echo "== 2-4: أستاذ مؤرشف\n";
q('UPDATE employees SET archived_at = NOW() WHERE id = ?', [$emp1]);
$t1->get('/teacher', 403);
check(true, 'ملف موظف مؤرشف ⇒ لا وصول لمساحة الأستاذ');
q('UPDATE employees SET archived_at = NULL WHERE id = ?', [$emp1]);

echo "== 2-4: أساتذة مدرسة العرض\n";
$demoPass = (string) q("SELECT setting_value FROM platform_settings WHERE setting_key = 'demo_password'")[0]['setting_value'];
$demoId = (int) q("SELECT id FROM schools WHERE code = 'demo'")[0]['id'];
$profs = (int) q('SELECT COUNT(*) AS n FROM users WHERE school_id = ? AND role_id = 4 AND employee_id IS NOT NULL', [$demoId])[0]['n'];
$teachers = (int) q('SELECT COUNT(DISTINCT employee_id) AS n FROM teacher_assignments WHERE school_id = ?', [$demoId])[0]['n'];
check($profs > 5 && $profs === $teachers, "حساب لكل أستاذ مسند في مدرسة العرض ($profs)");
$dp = new Client($base);
$dp->get('/login');
$dp->post('/login', ['school_code' => 'demo', 'username' => 'prof1', 'password' => $demoPass]);
$dp->get('/teacher');
check(str_contains($dp->last, '/teacher/grades?a='), 'prof1 يدخل إلى مساحته في مدرسة العرض');
$a1 = (int) q("SELECT ta.id FROM teacher_assignments ta JOIN users u ON u.employee_id = ta.employee_id WHERE u.username = 'prof1' AND u.school_id = ? LIMIT 1", [$demoId])[0]['id'];
$dp->get('/teacher/grades?a=' . $a1 . '&term=1');
check(str_contains($dp->last, 'أُقفلت نقاط الفصل'), 'العرض: الفصل الأول مقفل للأستاذ');
$other = (int) q("SELECT ta.id FROM teacher_assignments ta JOIN users u ON u.employee_id = ta.employee_id WHERE u.username = 'prof2' AND u.school_id = ? LIMIT 1", [$demoId])[0]['id'];
$dp->get('/teacher/grades?a=' . $other, 403);
check(true, 'العرض: prof1 ← إسناد prof2 = 403');
