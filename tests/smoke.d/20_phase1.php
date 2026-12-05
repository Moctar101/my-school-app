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
