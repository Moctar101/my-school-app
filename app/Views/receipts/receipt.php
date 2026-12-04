<?php
$titles = ['fees' => 'وصل دفع الرسوم', 'salary' => 'وصل دفع راتب', 'expense' => 'وصل صرف'];
$total = array_sum(array_column($lines, 'amount'));
?>
<div class="receipt">
  <?php App\Core\View::partial('print_header', ['docTitle' => $titles[$type] ?? 'وصل', 'docSub' => 'رقم ' . $number]) ?>
  <table class="kv">
    <?php foreach ($party as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
  </table>
  <table class="doc-table">
    <thead><tr><th>#</th><th>البيان</th><th>التاريخ</th><th>المبلغ</th><th>ملاحظة</th></tr></thead>
    <tbody>
    <?php foreach ($lines as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td class="text-start"><?= e($l['label']) ?></td><td class="num"><?= e($l['date']) ?></td><td class="num"><?= money($l['amount'], false) ?></td><td><?= e($l['note'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">المجموع</th><th class="num"><?= money($total) ?></th><th></th></tr></tfoot>
  </table>
  <div class="receipt-foot">
    <span>حُرّر بتاريخ <?= e(date_ar(today())) ?><?= $by ? ' · بواسطة ' . e($by) : '' ?></span>
    <div class="signs"><div><?= e($signLabel ?? 'توقيع الدافع') ?></div><div>توقيع المحاسب</div></div>
  </div>
</div>
