<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'التقرير المالي', 'docSub' => 'من ' . date_ar($from) . ' إلى ' . date_ar($to)]) ?>
  <table class="kv wide">
    <tr><th>المداخيل (الرسوم)</th><td class="num"><?= money($income) ?></td></tr>
    <tr><th>المصاريف</th><td class="num"><?= money($expenses) ?></td></tr>
    <tr><th>الرواتب</th><td class="num"><?= money($salaries) ?></td></tr>
    <tr><th>الصافي</th><td class="num"><b><?= money($net) ?></b></td></tr>
  </table>
  <table class="doc-table">
    <thead><tr><th>الشهر</th><th>المداخيل</th><th>المصاريف</th><th>الرواتب</th><th>الصافي</th></tr></thead>
    <tbody>
    <?php foreach ($months as $k => $m): ?>
      <tr><td><?= e(month_name((int) substr($k, 5, 2)) . ' ' . substr($k, 0, 4)) ?></td><td class="num"><?= money($m['income'] ?? 0, false) ?></td><td class="num"><?= money($m['expenses'] ?? 0, false) ?></td><td class="num"><?= money($m['salaries'] ?? 0, false) ?></td><td class="num"><?= money(($m['income'] ?? 0) - ($m['expenses'] ?? 0) - ($m['salaries'] ?? 0), false) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="signs"><div>المحاسب</div><div>المدير</div></div>
</div>
