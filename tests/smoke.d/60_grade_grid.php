<?php
/**
 * 2-3: شاشة «مادة كاملة» — الفرضان والامتحان لكل التلاميذ في نموذج واحد.
 * المتغيرات: $admin $surv $students $enr $college $plan $schoolId
 */
declare(strict_types=1);

echo "== 2-3: إدخال المادة كاملة\n";
$subj = (int) $plan[count($plan) - 1]['id'];
$e2 = $enr[$students[2]];
$e3 = $enr[$students[3]];
$grid = ['class_id' => $college['id'], 'subject_id' => $subj, 'term' => '2'];
$surv->get('/results/entry?class_id=' . $college['id'] . '&subject_id=' . $subj . '&term=2');
check(str_contains($surv->last, 'name="score[فرض1][' . $e2 . ']"') && str_contains($surv->last, 'name="score[امتحان][' . $e3 . ']"'),
    'الجدول يعرض ف1 وف2 والامتحان لكل تلميذ');
check(str_contains($surv->last, 'data-draft-key="grades:') && str_contains($surv->last, 'data-avg'), 'مفتاح المسودة وعمود المعدل موجودان');
check(!str_contains($surv->last, 'name="eval"'), 'لا اختيار للتقييم: كل التقييمات في شاشة واحدة');

$surv->post('/results/entry', $grid + [
    'score' => ['فرض1' => [$e2 => '11', $e3 => '14,5'], 'فرض2' => [$e2 => '13', $e3 => '16'], 'امتحان' => [$e2 => '9', $e3 => '25']],
    'note' => [$e2 => 'يحتاج متابعة'],
]);
$got = static function (int $e) use ($subj): array {
    $o = [];
    foreach (q('SELECT exam_type, score, note FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = 2', [$e, $subj]) as $r) {
        $o[$r['exam_type']] = $r;
    }
    return $o;
};
$r2 = $got($e2);
$r3 = $got($e3);
check(count($r2) === 3 && (float) $r2['فرض1']['score'] === 11.0 && (float) $r2['امتحان']['score'] === 9.0, 'حفظ التقييمات الثلاثة في طلب واحد');
check((float) $r3['فرض1']['score'] === 14.5 && (float) ($r3['امتحان']['score'] ?? 0) !== 25.0, 'الفاصلة تُقبل، والدرجة 25 > 20 مرفوضة');
check(str_contains($surv->follow(), '1 درجة غير صالحة'), 'رسالة الدرجات غير الصالحة');
check($r2['امتحان']['note'] === 'يحتاج متابعة' && $r2['فرض1']['note'] === null, 'الملاحظة تُحفظ مع الامتحان');

// تقييم غير مُرسل لا يُلمس، وحذف خانة واحدة يحذف تلك الدرجة فقط
$surv->post('/results/entry', $grid + ['score' => ['فرض2' => [$e2 => '']]]);
$r2 = $got($e2);
check(!isset($r2['فرض2']) && isset($r2['فرض1'], $r2['امتحان']) && $r2['امتحان']['note'] === 'يحتاج متابعة', 'إفراغ خانة يحذفها وحدها');

// تسجيل من قسم آخر يُتجاهل
$other = (int) q('SELECT e.id FROM enrollments e WHERE e.school_id = ? AND e.class_id <> ? LIMIT 1', [$schoolId, $college['id']])[0]['id'];
$surv->post('/results/entry', $grid + ['score' => ['فرض1' => [$other => '10']]]);
check(!q('SELECT id FROM results WHERE enrollment_id = ? AND subject_id = ?', [$other, $subj]), 'تلميذ من قسم آخر لا يُقبل');

// «حفظ والمادة التالية» يعود إلى أول مادة إن كانت الأخيرة (لا مادة بعدها): يبقى على نفس المادة
$surv->post('/results/entry', $grid + ['score' => ['فرض1' => [$e2 => '11']], 'next' => '1']);
check(str_contains((string) $surv->location, 'subject_id=' . $subj), 'لا مادة بعد الأخيرة');
$first = (int) $plan[0]['id'];
$surv->post('/results/entry', ['class_id' => $college['id'], 'subject_id' => $first, 'term' => '2', 'score' => ['فرض1' => [$e2 => '10']], 'next' => '1']);
check(str_contains((string) $surv->location, 'subject_id=' . (int) $plan[1]['id']), '«حفظ والتالية» ينتقل إلى المادة الثانية');
q('DELETE FROM results WHERE term = 2 AND subject_id IN (?, ?) AND school_id = ?', [$subj, $first, $schoolId]);
