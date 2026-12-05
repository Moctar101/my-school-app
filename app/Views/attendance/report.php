<?php
$cell = static fn(array $c, string $k) => isset($c[$k]) ? $c[$k]['n'] : 0;
?>
<div class="page-head">
  <div><h1>تقرير الغياب الشهري</h1><p><?= e(month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)) ?><?= $class ? ' · ' . e($class['name']) : '' ?></p></div>
  <?php if ($class): ?>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/attendance/report', ['class_id' => $class['id'], 'month' => $month, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> طباعة</a></div>
  <?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/attendance/report')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <input type="month" name="month" class="form-control" value="<?= e($month) ?>" data-autosubmit aria-label="الشهر">
</form>
<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => 'لا تلاميذ']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>#</th><th>التلميذ</th><th class="num">غياب غير مبرر</th><th class="num">غياب مبرر</th><th class="num">تأخر</th><th class="text-end"></th></tr></thead>
    <tbody><?php foreach ($students as $i => $s): $c = $counts[(int) $s['id']] ?? []; $abs = $cell($c, 'absent'); ?>
      <tr class="<?= $abs >= 4 ? 'row-weak' : '' ?>">
        <td class="num"><?= $i + 1 ?></td>
        <td data-label="التلميذ"><a href="<?= e(url('/students/' . $s['id'])) ?>"><?= e($s['full_name']) ?></a></td>
        <td data-label="غير مبرر" class="num fw-semibold"><?= $abs ?: '—' ?></td>
        <td data-label="مبرر" class="num"><?= $cell($c, 'excused') ?: '—' ?></td>
        <td data-label="تأخر" class="num"><?= $cell($c, 'late') ?: '—' ?></td>
        <td class="text-end actions"><?php if ($c): ?><a class="btn btn-sm btn-light" href="<?= e(url('/attendance/notice/' . $s['id'], ['month' => $month])) ?>" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> إشعار للولي</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<p class="small text-body-secondary mt-2">الأسطر المظللة: 4 غيابات غير مبررة أو أكثر في الشهر. الأرقام تعدّ الحصص/الفترات المسجلة.</p>
<?php endif; ?>
