<?php $total = array_sum(array_column($lessons, 'hours')); ?>
<div class="page-head">
  <div>
    <h1><?= e(__('tt.hours')) ?></h1>
    <p><?= e(__('tt.hours_help')) ?></p>
  </div>
</div>
<?php App\Core\View::partial('tt_tabs'); ?>
<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe'), 'text' => __('tt.no_classes')]) ?>
<?php else: ?>
<form class="filters" method="get" action="<?= e(url('/timetable/hours')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>
<form method="post" action="<?= e(url('/timetable/hours')) ?>" class="panel p-0">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <table class="table table-mobile mb-0">
    <thead><tr><th><?= e(__('matiere')) ?></th><th><?= e(__('enseignant')) ?></th><th class="num"><?= e(__('tt.per_week')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($lessons as $l): ?>
      <tr>
        <td data-label="<?= e(__('matiere')) ?>"><strong><?= e($l['name']) ?></strong></td>
        <td data-label="<?= e(__('enseignant')) ?>"><?= $l['teacher'] ? e($l['teacher']) : '<span class="chip chip-bad">' . e(__('tt.no_teacher')) . '</span>' ?></td>
        <td data-label="<?= e(__('tt.per_week')) ?>" class="num"><input class="form-control form-control-sm num tt-hours-input" type="number" min="0" max="20" name="hours[<?= (int) $l['subject_id'] ?>]" value="<?= (int) $l['hours'] ?>" aria-label="<?= e($l['name']) ?>">
          <?php if (!$l['custom']): ?><small class="text-body-secondary d-block"><?= e(__('tt.default')) ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="2"><?= e(__('total')) ?></th><th class="num<?= $total > $slots ? ' text-danger' : '' ?>"><?= (int) $total ?> / <?= (int) $slots ?></th></tr></tfoot>
  </table>
  <?php if ($total > $slots): ?><div class="alert alert-danger m-3"><?= e(__('tt.too_many_hours', ['n' => $total, 'slots' => $slots])) ?></div><?php endif; ?>
  <div class="p-3"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(__('enregistrer')) ?></button></div>
</form>
<?php endif; ?>
