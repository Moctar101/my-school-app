<?php
/**
 * الإصدار 4: رسوم القسم والتلميذ، الإعفاء، الدفع الجزئي، الرسوم الأخرى، المتأخرات، كشف الحساب، واتساب، الترحيل.
 * يُستدعى من tests/smoke.php (المتغيرات: $admin $acc $surv $students $periods $primary $college $schoolId).
 */
declare(strict_types=1);

echo "== الإصدار 4: الرسوم\n";
// رسوم القسم الإعدادي 2000 (الرسوم العامة 1500 من الإعدادات)
$admin->get('/classes');
$admin->post('/classes/' . $college['id'], ['name' => $college['name'], 'level_code' => '1AC', 'series' => '', 'monthly_fee' => '2000']);
check((float) q('SELECT monthly_fee FROM classes WHERE id = ?', [$college['id']])[0]['monthly_fee'] === 2000.0, 'رسوم خاصة بالقسم');

// إعفاء التلميذ الثاني (منحة)
$s1 = q('SELECT s.*, e.class_id FROM students s JOIN enrollments e ON e.student_id = s.id WHERE s.id = ?', [$students[1]])[0];
$admin->get('/students/' . $students[1] . '/edit');
$admin->post('/students/' . $students[1], ['full_name' => $s1['full_name'], 'gender' => $s1['gender'], 'birth_date' => $s1['birth_date'],
    'national_id' => $s1['national_id'], 'school_number' => $s1['school_number'], 'class_id' => $s1['class_id'],
    'guardian_name' => $s1['guardian_name'], 'guardian_phone' => $s1['guardian_phone'], 'guardian2_name' => $s1['guardian2_name'],
    'guardian2_phone' => $s1['guardian2_phone'], 'primary_guardian' => $s1['primary_guardian'], 'monthly_fee' => '0', 'fee_note' => 'منحة']);
check(q('SELECT monthly_fee FROM enrollments WHERE student_id = ?', [$students[1]])[0]['monthly_fee'] !== null, 'إعفاء تلميذ (رسوم = 0 على تسجيل السنة)');

// الدفع الجزئي
$acc->get('/payments/create?student_id=' . $students[2]);
check(str_contains($acc->last, '2,000'), 'نموذج الدفع يعرض رسوم القسم 2,000');
$acc->post('/payments', ['student_id' => $students[2], 'monthly_fee' => '800', 'paid_at' => date('Y-m-d'), 'months' => [$periods[0]], 'method' => 'masrvi']);
$acc->follow();
check(str_contains($acc->last, 'المتبقي 1,200'), 'وصل الدفع الجزئي يذكر المتبقي');
check(str_contains($acc->last, 'wa.me/2224'), 'الوصل فيه زر إرسال واتساب لولي الأمر');
$acc->post('/payments', ['student_id' => $students[2], 'monthly_fee' => '1500', 'paid_at' => date('Y-m-d'), 'months' => [$periods[0]]]);
check(str_contains($acc->follow(), 'يتجاوز المتبقي'), 'رفض مبلغ يتجاوز المتبقي');
$acc->get('/api/students/' . $students[2] . '/paid');
$api = json_decode($acc->get('/api/students/' . $students[2] . '/paid'), true);
check(($api['months'][$periods[0]]['status'] ?? '') === 'partial' && (float) $api['months'][$periods[0]]['remaining'] === 1200.0, 'واجهة الأشهر: جزئي والمتبقي 1200');
$acc->get('/payments/create?student_id=' . $students[2]);
$acc->post('/payments', ['student_id' => $students[2], 'monthly_fee' => '1200', 'paid_at' => date('Y-m-d'), 'months' => [$periods[0]]]);
$acc->follow();
$api = json_decode($acc->get('/api/students/' . $students[2] . '/paid'), true);
check($api['months'][$periods[0]]['status'] === 'paid', 'اكتمال الشهر بعد دفعتين');

// المعفى لا يمكن الدفع له شهرياً ولا يظهر في المتأخرين
$acc->get('/payments/create?student_id=' . $students[1]);
$acc->post('/payments', ['student_id' => $students[1], 'monthly_fee' => '1500', 'paid_at' => date('Y-m-d'), 'months' => [$periods[0]]]);
check(str_contains($acc->follow(), 'معفى'), 'رفض رسوم شهرية لتلميذ معفى');

// رسوم أخرى: تسجيل
$acc->get('/payments/create?student_id=' . $students[3]);
$acc->post('/payments', ['student_id' => $students[3], 'fee_type' => 'registration', 'amount' => '3000', 'paid_at' => date('Y-m-d'), 'method' => 'bankily', 'reference' => 'BK-778']);
$acc->follow();
check(str_contains($acc->last, 'رسوم التسجيل') && str_contains($acc->last, 'بنكيلي'), 'وصل رسوم التسجيل مع طريقة الدفع');

// المتأخرون
$acc->get('/payments/unpaid?period=' . $periods[0]);
check(!str_contains($acc->last, 'فاطمة بنت سيدي') && !str_contains($acc->last, 'محمد الأمين ولد أحمد'), 'المعفى والمكتمل خارج قائمة المتأخرين');
check(str_contains($acc->last, 'مريم بنت الشيخ') && str_contains($acc->last, 'wa.me/2224'), 'غير الدافع في القائمة مع رابط تذكير واتساب');
$acc->get('/payments/unpaid?mode=all&period=' . $periods[2]);
check(str_contains($acc->last, 'مريم بنت الشيخ'), 'المتأخرات المتراكمة');
$acc->get('/payments/unpaid?mode=all&period=' . $periods[2] . '&print=1');
$acc->get('/payments/unpaid?mode=all&period=' . $periods[2] . '&export=1');

// كشف الحساب والسجل والتقرير
$acc->get('/students/' . $students[2] . '/statement');
check(str_contains($acc->last, 'كشف حساب التلميذ') && str_contains($acc->last, 'مدفوع'), 'كشف حساب التلميذ');
$acc->get('/payments?class_id=' . $college['id']);
check(str_contains($acc->last, 'fee paid'), 'جدول الرسوم يجمع الدفعات الجزئية');
$acc->get('/payments?class_id=' . $primary['id']);
check(str_contains($acc->last, 'معفى'), 'جدول الرسوم يُظهر المعفى');
$acc->get('/payments/journal?method=bankily');
check(str_contains($acc->last, 'BK-778'), 'تصفية السجل بطريقة الدفع');
$acc->get('/reports/finance');
check(str_contains($acc->last, 'رسوم التسجيل'), 'التقرير المالي حسب نوع الرسوم');
$pid = (int) q("SELECT p.id FROM payments p JOIN enrollments e ON e.id = p.enrollment_id WHERE e.student_id = ? AND p.fee_type = 'monthly' ORDER BY p.id LIMIT 1", [$students[2]])[0]['id'];
$acc->get('/payments/' . $pid . '/edit');
$acc->post('/payments/' . $pid, ['amount' => '1900', 'paid_at' => date('Y-m-d'), 'method' => 'cash']);
check(str_contains($acc->follow(), 'يتجاوز'), 'تعديل دفعة لا يتجاوز رسوم الشهر');

echo "== الإصدار 4: الغياب وواتساب\n";
$surv->get('/attendance');
check(str_contains($surv->last, 'bi-whatsapp'), 'سجل الغياب فيه إشعار واتساب');
$surv->get('/attendance/notice/' . $students[0]);
check(str_contains($surv->last, 'wa.me'), 'إشعار الغياب قابل للإرسال عبر واتساب');

echo "== الإصدار 4: الترحيل حسب النتائج\n";
$target = q("SELECT id FROM classes WHERE school_id = ? AND level_code = '2AC' LIMIT 1", [$schoolId])[0]['id'];
$admin->get('/classes');
$admin->post('/classes/' . $college['id'] . '/move', ['target_class_id' => $target, 'who' => 'failed']);
check(count(q('SELECT id FROM enrollments WHERE class_id = ?', [$target])) === 0, 'لا راسبين ⇒ لا نقل');
// المرحلة 1: لا قرار ولا ترحيل قبل اكتمال الفصول الثلاثة
$admin->post('/classes/' . $college['id'] . '/move', ['target_class_id' => $target, 'who' => 'passed']);
check(count(q('SELECT id FROM enrollments WHERE class_id = ?', [$target])) === 0, 'لا ترحيل بفصل واحد فقط (لم يكتمل)');
check(str_contains($admin->follow(), 'لم تكتمل'), 'رسالة: النتائج لم تكتمل');
$surv->get('/results/annual?class_id=' . $college['id']);
check(str_contains($surv->last, 'لم يكتمل') && !str_contains($surv->last, 'ينتقل</span>'), 'النتائج السنوية: «لم يكتمل» بدل القرار');
foreach (['2', '3'] as $t) {
    foreach ($plan as $p) {
        foreach (['فرض1', 'فرض2', 'امتحان'] as $ev) {
            $surv->post('/results/entry', ['class_id' => $college['id'], 'subject_id' => $p['id'], 'term' => $t, 'eval' => $ev,
                'score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '15.5']]);
        }
    }
}
$surv->get('/results/annual?class_id=' . $college['id']);
check(str_contains($surv->last, 'ينتقل'), 'القرار يظهر بعد اكتمال الفصول الثلاثة');
$admin->post('/classes/' . $college['id'] . '/move', ['target_class_id' => $target, 'who' => 'passed']);
check(count(q('SELECT id FROM enrollments WHERE class_id = ?', [$target])) === 2, 'نقل الناجحين فقط (التسجيل نفسه يتغير قسمه داخل السنة)');
check(count(q('SELECT id FROM enrollments WHERE student_id = ?', [$students[3]])) === 1, 'النقل داخل السنة لا ينشئ تسجيلاً جديداً');
// الدرجات تتبع التلميذ بعد نقله أثناء السنة
$surv->get('/results?class_id=' . $target);
check(str_contains($surv->last, '15.50'), 'كشف القسم الجديد يحتفظ بدرجات التلميذ المنقول');
$admin->post('/classes/' . $target . '/move', ['target_class_id' => $college['id'], 'who' => 'all']);
