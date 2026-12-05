<div class="page-head">
  <div><h1>الاشتراكات</h1><p><?= count($rows) ?> دفعة · المجموع <strong><?= money($total) ?></strong></p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/platform/subscriptions', ['from' => $from, 'to' => $to, 'export' => 1])) ?>"><i class="bi bi-filetype-csv"></i> تصدير</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/subscriptions')) ?>">
  <label class="date-field"><span>من</span><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></label>
  <label class="date-field"><span>إلى</span><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></label>
  <button class="btn btn-secondary">عرض</button>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-credit-card', 'title' => 'لا دفعات في هذه الفترة', 'text' => 'تُسجَّل دفعات الاشتراك من صفحة كل مدرسة.']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>تاريخ الدفع</th><th>المدرسة</th><th>الفترة</th><th class="num">المبلغ</th><th>الطريقة</th><th>سجّلها</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="تاريخ الدفع" class="num"><?= e($r['paid_at']) ?></td>
        <td data-label="المدرسة"><a href="<?= e(url('/platform/schools/' . $r['school_id'])) ?>"><?= e($r['school_name']) ?></a></td>
        <td data-label="الفترة" class="num"><?= e($r['period_from']) ?> ← <?= e($r['period_to']) ?></td>
        <td data-label="المبلغ" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
        <td data-label="الطريقة"><?= e($r['method'] ?: '—') ?></td>
        <td data-label="سجّلها"><?= e($r['by_name'] ?? '—') ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php endif; ?>
