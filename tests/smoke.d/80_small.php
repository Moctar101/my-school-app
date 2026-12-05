<?php
/**
 * 2-5: تحسينات صغيرة — عدادات اللوحة، تصنيفات المصاريف، طباعة كل كشوف القسم، توحيد المصطلحات.
 * المتغيرات: $admin $acc $surv $college $primary $schoolId
 */
declare(strict_types=1);

echo "== 2-5: عدادات اللوحة\n";
$nT = (int) q("SELECT COUNT(*) AS n FROM employees WHERE school_id = ? AND role = 'teacher' AND archived_at IS NULL", [$schoolId])[0]['n'];
$nC = (int) q('SELECT COUNT(*) AS n FROM classes c JOIN schools s ON s.id = c.school_id WHERE c.school_id = ? AND c.school_year_id = (SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = \'current_year_id\')', [$schoolId, $schoolId])[0]['n'];
$admin->get('/');
preg_match_all('#<b class="num">([\d,]+)</b><span>(أستاذ|قسم|مادة)#u', $admin->last, $m, PREG_SET_ORDER);
$got = [];
foreach ($m as $x) {
    $got[$x[2]] = (int) str_replace(',', '', $x[1]);
}
check(($got['أستاذ'] ?? -1) === $nT && ($got['قسم'] ?? -1) === $nC && ($got['مادة'] ?? 0) > 5, "اللوحة: {$nT} أستاذ، {$nC} قسم، " . ($got['مادة'] ?? 0) . ' مادة');
$acc->get('/');
check(str_contains($acc->last, 'counts-strip'), 'العدادات تظهر للمحاسب أيضاً (أعداد فقط)');

echo "== 2-5: تصنيفات المصاريف\n";
$cats = array_column(q('SELECT name FROM expense_categories WHERE school_id = ? ORDER BY display_order', [$schoolId]), 'name');
foreach (['رواتب', 'وقود', 'كهرباء وماء', 'صيانة', 'أثاث', 'لوازم', 'أخرى'] as $c) {
    check(in_array($c, $cats, true), "تصنيف جاهز: $c");
}
$acc->get('/expenses');
check(str_contains($acc->last, '<option value="وقود">وقود</option>') && str_contains($acc->last, 'name="name"'), 'النموذج: قائمة التصنيفات + إضافة تصنيف');
$acc->post('/expenses/categories', ['name' => '  نقل   التلاميذ ']);
check(str_contains($acc->follow(), 'أُضيف التصنيف «نقل التلاميذ»'), 'إضافة تصنيف جديد (مع تنظيف المسافات)');
$acc->post('/expenses/categories', ['name' => 'نقل التلاميذ']);
check(str_contains($acc->follow(), 'موجود') && count(q("SELECT id FROM expense_categories WHERE school_id = ? AND name = 'نقل التلاميذ'", [$schoolId])) === 1, 'لا تكرار');
$acc->post('/expenses', ['amount' => '2500', 'date' => date('Y-m-d'), 'category' => 'نقل التلاميذ', 'note' => 'حافلة']);
$catId = (int) q("SELECT id FROM expense_categories WHERE school_id = ? AND name = 'نقل التلاميذ'", [$schoolId])[0]['id'];
$acc->post('/expenses/categories/' . $catId . '/delete', []);
check(str_contains($acc->follow(), 'مستعمل') && q('SELECT id FROM expense_categories WHERE id = ?', [$catId]), 'تصنيف مستعمل لا يُحذف');
$fuel = (int) q("SELECT id FROM expense_categories WHERE school_id = ? AND name = 'أثاث'", [$schoolId])[0]['id'];
$acc->post('/expenses/categories/' . $fuel . '/delete', []);
check(!q('SELECT id FROM expense_categories WHERE id = ?', [$fuel]), 'تصنيف غير مستعمل يُحذف');
$acc->post('/expenses/categories', ['name' => 'أثاث']);
$surv->post('/expenses/categories', ['name' => 'x'], 403);
check(true, 'التصنيفات للمالية فقط (المراقب 403)');

echo "== 2-5: طباعة كل كشوف القسم\n";
foreach ([[$college, 'bulletin'], [$primary, 'transcript']] as [$cls, $kind]) {
    $n = (int) q('SELECT COUNT(*) AS n FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.class_id = ? AND s.archived_at IS NULL', [$cls['id']])[0]['n'];
    $surv->get('/results/transcripts?class_id=' . $cls['id'] . '&term=1');
    $sheets = substr_count($surv->last, 'class="sheet transcript"');
    check($n > 0 && $sheets === $n && substr_count($surv->last, 'page-break') === $n - 1, "كشوف {$cls['name']}: {$sheets} كشف = {$n} تلميذ، صفحة لكل تلميذ");
    check(!str_contains($surv->last, '/results/transcript/'), 'لا أزرار الفصول داخل كل كشف');
}
$surv->get('/results?class_id=' . $college['id']);
check(str_contains($surv->last, '/results/transcripts?class_id=' . $college['id']), 'زر «كل كشوف التلاميذ» في كشف القسم');
$acc->get('/results/transcripts?class_id=' . $college['id'], 403);
check(true, 'المحاسب: 403');

echo "== 2-5: المصطلحات\n";
$bad = [];
foreach (glob(dirname(__DIR__, 2) . '/app/Views/{*,*/*}.php', GLOB_BRACE) ?: [] as $f) {
    if (preg_match('/الوكيل|للوكيل|الوكلاء/u', (string) file_get_contents($f))) {
        $bad[] = basename(dirname($f)) . '/' . basename($f);
    }
}
check(!$bad, '«ولي الأمر» بدل «الوكيل» في كل الواجهات' . ($bad ? ': ' . implode(' ', $bad) : ''));
$admin->get('/students/create');
check(str_contains($admin->last, 'القسم') && !preg_match('/<label[^>]*>\s*الفصل\s*</u', $admin->last), '«القسم» للقسم في نموذج التلميذ');
