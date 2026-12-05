<?php
use App\Models\Fee;

$badge = ['paid' => 'ok', 'exempt' => 'muted', 'partial' => 'warn', 'unpaid' => 'bad'];
?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'كشف حساب التلميذ', 'docSub' => 'السنة الدراسية ' . $yearName . ' · ' . date_ar(today())]) ?>
  <table class="kv">
    <tr><th>الاسم الكامل</th><td><?= e($s['full_name']) ?></td><th>الرقم المدرسي</th><td class="num"><?= e($s['school_number']) ?></td></tr>
    <tr><th>القسم</th><td><?= e($s['class_name']) ?></td><th>الرسوم الشهرية</th>
      <td><?= $due === null ? 'غير محددة' : ($due > 0 ? money($due) : 'معفى') ?><?= $s['fee_note'] ? ' (' . e($s['fee_note']) . ')' : '' ?></td></tr>
    <?php $g = primary_guardian($s); ?><tr><th>ولي الأمر</th><td><?= e($g['name'] ?: '—') ?></td><th>الهاتف</th><td class="num"><?= e($g['phone'] ?: '—') ?></td></tr>
  </table>

  <table class="doc-table">
    <thead><tr><th>الشهر</th><th>المستحق</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th><th>آخر دفع</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="text-start"><?= e($r['label']) ?></td>
        <td class="num"><?= $r['due'] === null ? '—' : money($r['due'], false) ?></td>
        <td class="num"><?= $r['paid'] ? money($r['paid'], false) : '—' ?></td>
        <td class="num"><?= $r['remaining'] === null ? '—' : ($r['remaining'] > 0 ? money($r['remaining'], false) : '0') ?></td>
        <td><span class="st st-<?= e($badge[$r['status']]) ?>"><?= e(Fee::STATUS_LABELS[$r['status']]) ?></span></td>
        <td class="num"><?= e($r['paid_at'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th>المجموع</th><th class="num"><?= $due === null ? '—' : money($tot['due'], false) ?></th><th class="num"><?= money($tot['paid'], false) ?></th>
        <th class="num"><?= $due === null ? '—' : money($tot['remaining'], false) ?></th><th colspan="2"></th></tr>
    </tfoot>
  </table>

  <?php if ($due !== null): ?>
    <p class="statement-sum">المتأخرات المستحقة حتى اليوم: <strong><?= money($tot['overdue']) ?></strong></p>
  <?php endif; ?>

  <?php if ($others): ?>
    <h2 class="doc-h2">رسوم أخرى</h2>
    <table class="doc-table">
      <thead><tr><th>البيان</th><th>التاريخ</th><th>المبلغ</th><th>طريقة الدفع</th><th>ملاحظة</th></tr></thead>
      <tbody>
      <?php foreach ($others as $o): ?>
        <tr><td class="text-start"><?= e(Fee::typeLabel($o['fee_type'])) ?></td><td class="num"><?= e($o['paid_at']) ?></td><td class="num"><?= money($o['amount'], false) ?></td>
          <td><?= e(Fee::methodLabel($o['method'])) ?></td><td><?= e($o['note'] ?: '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <div class="receipt-foot"><span>حُرّر بتاريخ <?= e(date_ar(today())) ?></span><div class="signs"><div>توقيع المحاسب</div><div>ختم المدرسة</div></div></div>
</div>
