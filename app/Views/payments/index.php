<div class="page-head">
  <div>
    <h1>الرسوم الشهرية</h1>
    <p>الأخضر مدفوع، والأصفر دُفع متأخراً (بعد يوم <?= (int) $lateDay ?>)، والبرتقالي دفع جزئي، و«معفى» لمن أُعفي من الرسوم. انقر الخانة للتسجيل أو التعديل.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', ['class_id' => $class['id'] ?? null])) ?>"><i class="bi bi-hourglass-split"></i><span class="d-none d-sm-inline"> المتأخرون</span></a>
    <a class="btn btn-primary" href="<?= e(url('/payments/create')) ?>"><i class="bi bi-plus-circle"></i> تسجيل دفعة</a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?> (<?= (int) $c['students_count'] ?>)</option><?php endforeach; ?>
  </select>
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="تصفية سريعة بالاسم…" data-table-filter="#feesTable" aria-label="تصفية"></div>
</form>

<?php if (!$class || !$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-cash-coin', 'title' => 'لا تلاميذ في هذا القسم']) ?>
<?php else: ?>
<div class="panel p-0 table-scroll">
  <table class="table table-sm align-middle mb-0 fees-table" id="feesTable">
    <thead>
      <tr>
        <th class="sticky-col">التلميذ</th>
        <?php foreach ($months as $m): ?><th class="text-center<?= $m['period'] === $currentPeriod ? ' is-now' : '' ?>"><?= e($m['short']) ?><small class="d-block num"><?= $m['year'] ?></small></th><?php endforeach; ?>
        <th class="text-center">المجموع</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($students as $s): $row = $matrix[(int) $s['id']] ?? []; $sum = 0; $due = App\Models\Fee::due($s); ?>
      <tr data-filter-text="<?= e($s['full_name'] . ' ' . $s['school_number']) ?>">
        <td class="sticky-col"><a href="<?= e(url('/students/' . $s['id'] . '/statement')) ?>" title="كشف الحساب"><?= e($s['full_name']) ?></a>
          <?php if ($s['monthly_fee'] !== null): ?><small class="d-block text-body-secondary"><?= (float) $s['monthly_fee'] > 0 ? 'رسوم خاصة: ' . money($s['monthly_fee'], false) : 'معفى' ?><?= $s['fee_note'] ? ' · ' . e($s['fee_note']) : '' ?></small><?php endif; ?></td>
        <?php foreach ($months as $m):
          $p = $row[$m['period']] ?? null;
          $paid = (float) ($p['amount'] ?? 0);
          $st = App\Models\Fee::status($due, $paid);
          $late = false;
          if ($p) {
              $sum += $paid;
              $late = substr((string) $p['paid_at'], 0, 7) > substr($m['period'], 0, 7)
                  || (substr((string) $p['paid_at'], 0, 7) === substr($m['period'], 0, 7) && (int) substr((string) $p['paid_at'], 8, 2) > $lateDay);
          }
          $editUrl = $p ? ($p['count'] > 1 ? url('/students/' . $s['id'] . '/statement') : url('/payments/' . $p['id'] . '/edit')) : null; ?>
          <td class="text-center">
            <?php if ($st === 'exempt'): ?>
              <span class="fee exempt">معفى</span>
            <?php elseif ($st === 'paid'): ?>
              <a class="fee paid<?= $late ? ' late' : '' ?>" href="<?= e($editUrl) ?>" title="دُفع <?= e($p['paid_at']) ?>"><?= money($paid, false) ?></a>
            <?php elseif ($st === 'partial'): ?>
              <a class="fee partial" href="<?= e(url('/payments/create', ['student_id' => $s['id'], 'period' => $m['period']])) ?>" title="دُفع <?= e(money($paid)) ?> من <?= e(money($due)) ?> — انقر لإكمال الدفع"><?= money($paid, false) ?></a>
            <?php else: ?>
              <a class="fee due<?= $m['period'] <= $currentPeriod ? ' overdue' : '' ?>" href="<?= e(url('/payments/create', ['student_id' => $s['id'], 'period' => $m['period']])) ?>" aria-label="تسجيل <?= e($m['label']) ?> لـ <?= e($s['full_name']) ?>">+</a>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
        <td class="text-center num fw-semibold"><?= $sum ? money($sum, false) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th class="sticky-col">المجموع</th>
        <?php $grand = 0; foreach ($months as $m): $t = $totals[$m['period']]; $grand += $t['sum']; ?>
          <th class="text-center num"><?= $t['sum'] ? money($t['sum'], false) : '—' ?><small class="d-block fw-normal"><?= $t['count'] ?>/<?= count($students) ?></small></th>
        <?php endforeach; ?>
        <th class="text-center num"><?= money($grand, false) ?></th>
      </tr>
    </tfoot>
  </table>
</div>
<?php endif; ?>
