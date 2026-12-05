<?php
/**
 * المرحلة 1: أوزان الفصول، و(تُضاف لاحقاً) الاشتراك، وسجل النقاط، والغياب، والصلاحيات.
 * يُستدعى من tests/smoke.php (المتغيرات: $admin $acc $surv $students $college $schoolId $plan).
 */
declare(strict_types=1);

echo "== المرحلة 1: أوزان الفصول\n";
$settingsForm = ['school_name' => 'مدرسة النجاح الحرة', 'stage' => 'both', 'school_phone' => '22334455',
    'year_start_month' => '10', 'year_months_count' => '9', 'monthly_fee' => '1500', 'late_day' => '5', 'grade_scale' => '20',
    'secondary_pass' => '10', 'comp_weight' => '2'];
$admin->get('/settings');
check(str_contains($admin->last, 'name="term_w3"'), 'حقول أوزان الفصول في الإعدادات');
$admin->post('/settings', $settingsForm + ['term_w1' => '0', 'term_w2' => '0', 'term_w3' => '0']);
check(str_contains($admin->follow(), 'أكبر من صفر'), 'رفض أوزان كلها صفر');
$admin->post('/settings', $settingsForm + ['term_w1' => '1', 'term_w2' => '1', 'term_w3' => '2']);
check(str_contains($admin->follow(), 'success'), 'حفظ أوزان 1/1/2');
$admin->get('/results/annual?class_id=' . $college['id']);
check(str_contains($admin->last, 'ف3 × 2') && str_contains($admin->last, '÷ 4'), 'صيغة المعدل السنوي الموزون معروضة');
$admin->post('/settings', $settingsForm);   // دون الحقول ⇒ تعود 1/1/1
$admin->follow();
check(q("SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = 'term_w3'", [$schoolId])[0]['setting_value'] === '1', 'الحقول الفارغة ⇒ متوسط بسيط');

echo "== المرحلة 1: سجل تعديل النقاط\n";
$subj = (int) $plan[0]['id'];
$entry = ['class_id' => $college['id'], 'subject_id' => $subj, 'term' => '1', 'eval' => 'امتحان'];
$logCount = static fn() => (int) q('SELECT COUNT(*) AS n FROM grade_log WHERE enrollment_id = ? AND subject_id = ?', [$enr[$students[3]], $subj])[0]['n'];
$n0 = $logCount();
check($n0 > 0, 'الإدخال الأول للدرجات مسجّل (القديمة فارغة)');
$surv->get('/results/entry?class_id=' . $college['id']);
$surv->post('/results/entry', $entry + ['score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '15.5']]);   // نفس القيم ⇒ لا سطر جديد
check($logCount() === $n0, 'حفظ نفس الدرجة لا يضيف سطراً');
$surv->post('/results/entry', $entry + ['score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '14']]);
$last = q('SELECT g.*, u.username FROM grade_log g LEFT JOIN users u ON u.id = g.user_id WHERE g.enrollment_id = ? AND g.subject_id = ? ORDER BY g.id DESC LIMIT 1', [$enr[$students[3]], $subj])[0];
check((float) $last['old_score'] === 15.5 && (float) $last['new_score'] === 14.0 && $last['username'] === 'surv'
    && $last['exam_type'] === 'امتحان' && (int) $last['term'] === 1 && $last['created_at'] !== '', 'التعديل مسجّل: 15.5 ← 14 بواسطة المراقب مع الوقت');
$surv->post('/results/entry', $entry + ['score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '']]);
$last = q('SELECT * FROM grade_log WHERE enrollment_id = ? AND subject_id = ? ORDER BY id DESC LIMIT 1', [$enr[$students[3]], $subj])[0];
check((float) $last['old_score'] === 14.0 && $last['new_score'] === null, 'الحذف مسجّل: 14 ← فارغ');
$surv->post('/results/entry', $entry + ['score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '15.5']]);   // إرجاع القيمة
$admin->get('/results/log?student_id=' . $students[3]);
check(str_contains($admin->last, '15.5 ← 14') || str_contains($admin->last, '15.50 ← 14'), 'صفحة السجل تعرض القديمة ← الجديدة');
$surv->get('/results/log', 403);
check(true, 'سجل النقاط للمدير فقط');

echo "== المرحلة 1: الغياب بلا تكرار\n";
$roll = ['class_id' => $primary['id'], 'date' => date('Y-m-d'), 'period' => 'اليوم كاملاً'];
$surv->get('/attendance/roll?class_id=' . $primary['id']);
$surv->post('/attendance/roll', $roll + ['status' => [$students[0] => 'absent', $students[1] => 'present']]);
$surv->post('/attendance/roll', $roll + ['status' => [$students[0] => 'late', $students[1] => 'present']]);
$rows = q('SELECT status FROM attendance_students WHERE enrollment_id = ? AND date = ? AND period = ?', [$enr[$students[0]], $roll['date'], $roll['period']]);
check(count($rows) === 1 && $rows[0]['status'] === 'late', 'حفظ الحصة مرتين ⇒ سجل واحد بآخر حالة');
