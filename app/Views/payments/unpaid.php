<?php $q = ['period' => $period, 'class_id' => $classId ?: null]; ?>
<div class="page-head">
  <div>
    <h1>المتأخرون عن الدفع</h1>
    <p><?= count($rows) ?> تلميذ لم يدفع رسوم <?= e($label) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> طباعة</span></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['export' => 1])) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments/unpaid')) ?>">
  <select name="period" class="form-select" data-autosubmit aria-label="الشهر">
    <?php foreach ($months as $m): ?><option value="<?= e($m['period']) ?>"<?= selected($m['period'], $period) ?>><?= e($m['label']) ?></option><?php endforeach; ?>
  </select>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $classId) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-check2-circle', 'title' => 'الجميع دفعوا رسوم ' . $label]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>التلميذ</th><th>القسم</th><th>الوكيل</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="التلميذ"><a href="<?= e(url('/students/' . $r['id'])) ?>"><?= e($r['full_name']) ?></a><small class="d-block num text-body-secondary"><?= e($r['school_number']) ?></small></td>
        <td data-label="القسم"><?= e($r['class_name']) ?></td>
        <td data-label="الوكيل"><?= e($r['guardian_name'] ?: '—') ?>
          <?php if ($r['guardian_phone']): ?><a class="d-block num" href="tel:<?= e($r['guardian_phone']) ?>"><i class="bi bi-telephone"></i> <?= e($r['guardian_phone']) ?></a><?php endif; ?></td>
        <td class="text-end actions"><a class="btn btn-sm btn-primary" href="<?= e(url('/payments/create', ['student_id' => $r['id'], 'period' => $period])) ?>"><i class="bi bi-plus-circle"></i> تسجيل الدفع</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
