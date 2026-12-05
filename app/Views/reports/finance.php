<?php
$chart = ['labels' => [], 'series' => [['name' => 'المداخيل', 'values' => []], ['name' => 'المصاريف والرواتب', 'values' => []]]];
foreach ($months as $k => $m) {
    $chart['labels'][] = month_name((int) substr($k, 5, 2));
    $chart['series'][0]['values'][] = round($m['income'] ?? 0);
    $chart['series'][1]['values'][] = round(($m['expenses'] ?? 0) + ($m['salaries'] ?? 0));
}
?>
<div class="page-head">
  <div><h1>التقرير المالي</h1><p>من <?= e(date_ar($from)) ?> إلى <?= e(date_ar($to)) ?></p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/reports/finance', ['from' => $from, 'to' => $to, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> طباعة</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/reports/finance')) ?>">
  <label class="date-field"><span>من</span><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></label>
  <label class="date-field"><span>إلى</span><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></label>
  <button class="btn btn-secondary">عرض</button>
</form>

<div class="kpis">
  <div class="kpi kpi-good"><span class="kpi-label">المداخيل (الرسوم)</span><span class="kpi-value"><?= money($income, false) ?></span></div>
  <div class="kpi"><span class="kpi-label">المصاريف</span><span class="kpi-value"><?= money($expenses, false) ?></span></div>
  <div class="kpi"><span class="kpi-label">الرواتب</span><span class="kpi-value"><?= money($salaries, false) ?></span></div>
  <div class="kpi <?= $net < 0 ? 'kpi-alert' : 'kpi-good' ?>"><span class="kpi-label">الصافي</span><span class="kpi-value"><?= money($net, false) ?></span><span class="kpi-foot">أوقية</span></div>
</div>

<div class="grid-2">
  <section class="panel">
    <header class="panel-head"><h2>حسب الشهر</h2></header>
    <?php if ($months): ?><div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="مخطط شهري"></div><?php endif; ?>
    <table class="table table-sm mb-0 mt-2">
      <thead><tr><th>الشهر</th><th class="num">المداخيل</th><th class="num">المصاريف</th><th class="num">الرواتب</th><th class="num">الصافي</th></tr></thead>
      <tbody>
      <?php foreach ($months as $k => $m): $n = ($m['income'] ?? 0) - ($m['expenses'] ?? 0) - ($m['salaries'] ?? 0); ?>
        <tr><td><?= e(month_name((int) substr($k, 5, 2)) . ' ' . substr($k, 0, 4)) ?></td><td class="num"><?= money($m['income'] ?? 0, false) ?></td><td class="num"><?= money($m['expenses'] ?? 0, false) ?></td><td class="num"><?= money($m['salaries'] ?? 0, false) ?></td><td class="num fw-semibold <?= $n < 0 ? 'text-danger' : '' ?>"><?= money($n, false) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <div class="stack">
    <section class="panel">
      <header class="panel-head"><h2>الرسوم حسب القسم</h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byClass as $c): ?><tr><td><?= e($c['name']) ?></td><td class="num"><?= (int) $c['n'] ?> دفعة</td><td class="num fw-semibold"><?= money($c['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byClass): ?><tr><td class="text-body-secondary">لا بيانات</td></tr><?php endif; ?>
      </tbody></table>
    </section>
    <section class="panel">
      <header class="panel-head"><h2>المداخيل حسب النوع وطريقة الدفع</h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byType as $t): ?><tr><td><?= e(App\Models\Fee::typeLabel($t['k'])) ?></td><td class="num fw-semibold"><?= money($t['total'], false) ?></td></tr><?php endforeach; ?>
        <?php foreach ($byMethod as $t): ?><tr class="text-body-secondary"><td><i class="bi bi-wallet2"></i> <?= e(App\Models\Fee::methodLabel($t['k'])) ?></td><td class="num"><?= money($t['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byType): ?><tr><td class="text-body-secondary">لا بيانات</td></tr><?php endif; ?>
      </tbody></table>
    </section>
    <section class="panel">
      <header class="panel-head"><h2>المصاريف حسب التصنيف</h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byCategory as $c): ?><tr><td><?= e($c['category'] ?: 'بدون تصنيف') ?></td><td class="num fw-semibold"><?= money($c['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byCategory): ?><tr><td class="text-body-secondary">لا بيانات</td></tr><?php endif; ?>
      </tbody></table>
    </section>
  </div>
</div>
