<?php
$cell = static fn(array $c, string $k) => isset($c[$k]) ? $c[$k]['n'] : 0;
?>
<div class="page-head">
  <div><h1><?= e(__('rapport_mensuel_des_absences')) ?></h1><p><?= e(month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)) ?><?= $class ? ' · ' . e($class['name']) : '' ?></p></div>
  <?php if ($class): ?>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/attendance/report', ['class_id' => $class['id'], 'month' => $month, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> <?= e(__('imprimer')) ?></a></div>
  <?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/attendance/report')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <input type="month" name="month" class="form-control" value="<?= e($month) ?>" data-autosubmit aria-label="<?= e(__('mois_2')) ?>">
</form>
<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => __('aucun_eleve')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>#</th><th><?= e(__('eleve')) ?></th><th class="num"><?= e(__('absence_non_justifiee')) ?></th><th class="num"><?= e(__('absence_justifiee')) ?></th><th class="num"><?= e(__('retard_s')) ?></th><th class="text-end"></th></tr></thead>
    <tbody><?php foreach ($students as $i => $s): $c = $counts[(int) $s['id']] ?? []; $abs = $cell($c, 'absent'); ?>
      <tr class="<?= $abs >= 4 ? 'row-weak' : '' ?>">
        <td class="num"><?= $i + 1 ?></td>
        <td data-label="<?= e(__('eleve')) ?>"><a href="<?= e(url('/students/' . $s['id'])) ?>"><?= e($s['full_name']) ?></a></td>
        <td data-label="<?= e(__('non_justifiee')) ?>" class="num fw-semibold"><?= $abs ?: '—' ?></td>
        <td data-label="<?= e(__('justifiee')) ?>" class="num"><?= $cell($c, 'excused') ?: '—' ?></td>
        <td data-label="<?= e(__('retard_s')) ?>" class="num"><?= $cell($c, 'late') ?: '—' ?></td>
        <td class="text-end actions"><?php if ($c): ?><a class="btn btn-sm btn-light" href="<?= e(url('/attendance/notice/' . $s['id'], ['month' => $month])) ?>" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> <?= e(__('avis_au_parent')) ?></a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<p class="small text-body-secondary mt-2"><?= e(__('lignes_surlignees_4_absences_non_justifi')) ?></p>
<?php endif; ?>
