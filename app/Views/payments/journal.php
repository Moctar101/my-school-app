<?php use App\Models\Fee;
$q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'class_id' => $f['class_id'] ?: null, 'q' => $f['q'], 'fee_type' => $f['fee_type'], 'method' => $f['method']]); ?>
<div class="page-head">
  <div>
    <h1>سجل الدفعات</h1>
    <p><?= num($pg->total) ?> دفعة · المجموع <strong><?= money($total) ?></strong>
      <?php foreach ($byMethod as $bm): ?><span class="ms-2 small text-body-secondary">· <?= e(Fee::methodLabel($bm['method'])) ?>: <?= money($bm['total'], false) ?></span><?php endforeach; ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/journal', $q + ['export' => 1])) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
    <a class="btn btn-primary" href="<?= e(url('/payments/create')) ?>"><i class="bi bi-plus-circle"></i> تسجيل دفعة</a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments/journal')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="اسم التلميذ أو رقمه أو مرجع العملية" aria-label="بحث"></div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="fee_type" class="form-select" data-autosubmit aria-label="نوع الرسوم">
    <option value="">كل الأنواع</option>
    <?php foreach (Fee::TYPES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['fee_type']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="method" class="form-select" data-autosubmit aria-label="طريقة الدفع">
    <option value="">كل الطرق</option>
    <?php foreach (Fee::METHODS as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['method']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span>من</span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span>إلى</span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary">عرض</button>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-receipt', 'title' => 'لا دفعات في هذه الفترة']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الوصل</th><th>التاريخ</th><th>التلميذ</th><th>البيان</th><th class="num">المبلغ</th><th>الطريقة</th><th>سجّلها</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="الوصل" class="num">R-<?= str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT) ?></td>
        <td data-label="التاريخ" class="num"><?= e($r['paid_at']) ?></td>
        <td data-label="التلميذ"><a href="<?= e(url('/students/' . $r['student_id'])) ?>"><?= e($r['full_name']) ?></a><small class="d-block text-body-secondary"><?= e($r['class_name']) ?></small></td>
        <td data-label="البيان"><?= e(Fee::lineLabel($r)) ?></td>
        <td data-label="المبلغ" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
        <td data-label="الطريقة"><?= e(Fee::methodLabel($r['method'])) ?><?php if ($r['reference']): ?><small class="d-block num text-body-secondary" dir="ltr"><?= e($r['reference']) ?></small><?php endif; ?></td>
        <td data-label="سجّلها"><?= e($r['created_by_name'] ?? '—') ?></td>
        <td class="text-end actions">
          <a class="btn btn-sm btn-light" href="<?= e(url('/payments/receipt', ['ids' => $r['id']])) ?>" target="_blank" rel="noopener" title="الوصل"><i class="bi bi-printer"></i></a>
          <a class="btn btn-sm btn-light" href="<?= e(url('/payments/' . $r['id'] . '/edit')) ?>" title="تعديل"><i class="bi bi-pencil"></i></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
