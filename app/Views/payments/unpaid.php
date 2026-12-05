<?php $q = ['period' => $period, 'class_id' => $classId ?: null, 'mode' => $mode === 'all' ? 'all' : null]; ?>
<div class="page-head">
  <div>
    <h1>المتأخرون عن الدفع</h1>
    <p><?= count($rows) ?> تلميذ <?= $mode === 'all' ? 'عليهم متأخرات ' : 'لم يُكملوا رسوم ' ?><?= e($label) ?>
      <?php if ($totalRemaining > 0): ?> · المتبقي <strong><?= money($totalRemaining) ?></strong><?php endif; ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> طباعة</span></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['export' => 1])) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments/unpaid')) ?>">
  <select name="mode" class="form-select" data-autosubmit aria-label="العرض">
    <option value="">شهر محدد</option>
    <option value="all"<?= selected('all', $mode) ?>>كل المتأخرات حتى الشهر</option>
  </select>
  <select name="period" class="form-select" data-autosubmit aria-label="الشهر">
    <?php foreach ($months as $m): ?><option value="<?= e($m['period']) ?>"<?= selected($m['period'], $period) ?>><?= e($m['label']) ?></option><?php endforeach; ?>
  </select>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $classId) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-check2-circle', 'title' => 'لا متأخرات: ' . $label]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>التلميذ</th><th>القسم</th><th>الأشهر</th><th class="num">المتبقي</th><th>الوكيل</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="التلميذ"><a href="<?= e(url('/students/' . $r['id'] . '/statement')) ?>" target="_blank" rel="noopener"><?= e($r['full_name']) ?></a><small class="d-block num text-body-secondary"><?= e($r['school_number']) ?></small></td>
        <td data-label="القسم"><?= e($r['class_name']) ?></td>
        <td data-label="الأشهر"><?= e($r['months_label']) ?><?php if (($r['status'] ?? '') === 'partial'): ?> <span class="badge text-bg-warning">جزئي</span><?php endif; ?></td>
        <td data-label="المتبقي" class="num fw-semibold"><?= $r['remaining'] !== null ? money($r['remaining'], false) : '—' ?></td>
        <td data-label="الوكيل"><?= e($r['guardian_name'] ?: '—') ?>
          <?php if ($r['guardian_phone']): ?><a class="d-block num" href="tel:<?= e($r['guardian_phone']) ?>"><i class="bi bi-telephone"></i> <?= e($r['guardian_phone']) ?></a><?php endif; ?></td>
        <td class="text-end actions">
          <?php if ($r['wa']): ?><a class="btn btn-sm btn-whatsapp" href="<?= e($r['wa']) ?>" target="_blank" rel="noopener" title="تذكير الوكيل عبر واتساب"><i class="bi bi-whatsapp"></i><span class="d-md-none"> تذكير</span></a><?php endif; ?>
          <a class="btn btn-sm btn-primary" href="<?= e(url('/payments/create', ['student_id' => $r['id'], 'period' => $r['months'][0]])) ?>"><i class="bi bi-plus-circle"></i> تسجيل الدفع</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
