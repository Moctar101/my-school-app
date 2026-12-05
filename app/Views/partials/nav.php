<?php
/** عناصر القائمة حسب الدور. يُستخدم في الشريط الجانبي */
$staff = [1, 2];
$finance = [1, 3];
if (App\Core\Auth::isOwner() && !App\Core\Tenant::impersonating()) {
    return [
        ['group' => null, 'items' => [
            ['/platform', 'bi-speedometer2', 'لوحة المنصة', [9]],
        ]],
        ['group' => 'الإدارة', 'items' => [
            ['/platform/schools', 'bi-buildings', 'المدارس', [9]],
            ['/platform/subscriptions', 'bi-credit-card', 'الاشتراكات', [9]],
            ['/platform/users', 'bi-people', 'المستخدمون', [9]],
        ]],
        ['group' => 'النظام', 'items' => [
            ['/platform/settings', 'bi-sliders', 'إعدادات المنصة', [9]],
            ['/platform/logs', 'bi-bug', 'الأخطاء والسجل', [9]],
            ['/platform/system', 'bi-cpu', 'تشخيص الخادم', [9]],
            ['/platform/audit', 'bi-activity', 'سجل النشاط العام', [9]],
        ]],
    ];
}
if ((int) (user()['role_id'] ?? 0) === 4) {
    return [
        ['group' => null, 'items' => [
            ['/teacher', 'bi-house-door', 'مساحتي', [4]],
            ['/teacher/attendance', 'bi-calendar2-check', 'غياب الحصة', [4]],
            ['/teacher/grades', 'bi-pencil-square', 'الدرجات', [4]],
            ['/profile', 'bi-person-gear', 'حسابي', [4]],
        ]],
    ];
}
return [
    ['group' => null, 'items' => [
        ['/', 'bi-house-door', 'الرئيسية', [1, 2, 3]],
    ]],
    ['group' => 'التمدرس', 'items' => [
        ['/students', 'bi-people', 'التلاميذ', [1, 2, 3]],
        ['/classes', 'bi-grid-3x3-gap', 'الأقسام والسنوات', $staff],
        ['/subjects', 'bi-journal-bookmark', 'المواد والضوارب', $staff],
    ]],
    ['group' => 'الغياب', 'items' => [
        ['/attendance/roll', 'bi-calendar2-check', 'تسجيل غياب التلاميذ', $staff],
        ['/attendance/staff', 'bi-person-check', 'حضور الموظفين', $staff],
        ['/attendance/report', 'bi-calendar3', 'التقرير الشهري', $staff],
        ['/attendance', 'bi-calendar2-x', 'سجل الغياب', $staff],
    ]],
    ['group' => 'النتائج', 'items' => [
        ['/results/entry', 'bi-pencil-square', 'إدخال الدرجات', $staff],
        ['/results', 'bi-award', 'كشوف النتائج', $staff],
        ['/results/annual', 'bi-trophy', 'النتائج السنوية', $staff],
    ]],
    ['group' => 'المالية', 'items' => [
        ['/payments', 'bi-cash-coin', 'الرسوم الشهرية', $finance],
        ['/payments/unpaid', 'bi-hourglass-split', 'المتأخرون عن الدفع', $finance],
        ['/payments/journal', 'bi-receipt', 'سجل الدفعات', $finance],
        ['/expenses', 'bi-wallet2', 'المصاريف', $finance],
        ['/salaries', 'bi-cash-stack', 'الرواتب', $finance],
        ['/reports/finance', 'bi-graph-up', 'التقرير المالي', $finance],
    ]],
    ['group' => 'الإدارة', 'items' => [
        ['/employees', 'bi-person-badge', 'الموظفون', $staff],
        ['/teachers', 'bi-easel', 'الأساتذة والإسناد', [1]],
        ['/users', 'bi-shield-lock', 'المستخدمون', [1]],
        ['/settings', 'bi-gear', 'الإعدادات', [1]],
        ['/subscription', 'bi-credit-card', 'الاشتراك', [1]],
        ['/audit', 'bi-activity', 'سجل النشاط', [1]],
        ['/backup', 'bi-cloud-download', 'النسخة الاحتياطية', [1]],
    ]],
];
