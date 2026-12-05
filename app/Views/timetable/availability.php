<?php use App\Models\Timetable; ?>
<div class="page-head">
  <div>
    <h1><?= e(__('tt.availability')) ?></h1>
    <p><?= e(__('tt.availability_help')) ?></p>
  </div>
</div>
<?php App\Core\View::partial('tt_tabs'); ?>
<?php if (!$teacher): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-easel', 'title' => __('aucun_enseignant'), 'text' => __('ajoutez_d_abord_l_enseignant_dans')]) ?>
<?php else: ?>
<form class="filters" method="get" action="<?= e(url('/timetable/availability')) ?>">
  <select name="employee_id" class="form-select" data-autosubmit aria-label="<?= e(__('enseignant')) ?>">
    <?php foreach ($teachers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $teacher['id']) ?>><?= e($t['full_name']) ?></option><?php endforeach; ?>
  </select>
</form>
<form method="post" action="<?= e(url('/timetable/availability')) ?>" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="employee_id" value="<?= (int) $teacher['id'] ?>">
  <div class="tt-scroll">
  <table class="tt-grid tt-avail">
    <thead><tr><th class="tt-time"></th><?php foreach ($days as $d): ?><th data-short="<?= e(Timetable::dayName($d, true)) ?>"><?= e(Timetable::dayName($d)) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($periods as $p): ?>
      <tr><th class="tt-time"><b><?= e(__('tt.period_n', ['n' => $p['num']])) ?></b><small class="ltr"><?= e($p['start']) ?>–<?= e($p['end']) ?></small></th>
        <?php foreach ($days as $d): $k = $d . '-' . $p['num']; ?>
          <td><label class="tt-off"><input type="checkbox" name="off[]" value="<?= e($k) ?>"<?= isset($off[$k]) ? ' checked' : '' ?>><span><?= e(__('tt.unavailable')) ?></span></label></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <button class="btn btn-primary mt-3"><i class="bi bi-check-lg"></i> <?= e(__('enregistrer')) ?></button>
  <a class="btn btn-outline-secondary mt-3" href="<?= e(url('/timetable/print', ['employee_id' => $teacher['id']])) ?>"><i class="bi bi-printer"></i> <?= e(__('tt.print_teacher')) ?></a>
</form>
<?php endif; ?>
