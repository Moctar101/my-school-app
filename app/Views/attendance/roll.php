<?php $statusLabels = App\Controllers\AttendanceController::statuses(); ?>
<div class="page-head">
  <div>
    <h1><?= e(__('saisie_des_absences_des_eleves')) ?></h1>
    <p><?= e(__('tout_le_monde_est_present_par')) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance/report', ['class_id' => $class['id'] ?? null])) ?>"><i class="bi bi-calendar3"></i><span class="d-none d-sm-inline"> <?= e(__('rapport_mensuel')) ?></span></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance')) ?>"><i class="bi bi-list-ul"></i><span class="d-none d-sm-inline"> <?= e(__('registre')) ?></span></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/attendance/roll')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?> (<?= (int) $c['students_count'] ?>)</option><?php endforeach; ?>
  </select>
  <input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" data-autosubmit aria-label="<?= e(__('date')) ?>">
  <select name="period" class="form-select" data-autosubmit aria-label="<?= $secondary ? __('seance_2') : __('periode') ?>">
    <?php foreach ($periods as $p): ?><option value="<?= e($p) ?>"<?= selected($p, $period) ?>><?= e(period_name($p)) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$classes || !$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe_dans_l_annee_scolaire'),
      'text' => __('creez_les_classes_ou_choisissez_l'), 'actionUrl' => url('/classes'), 'actionLabel' => __('classes_et_annees')]) ?>
<?php elseif (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => __('aucun_eleve_actif_dans_cette_classe'),
      'text' => $inactive ? __('msg.class_archived_only', ['n' => $inactive]) : __('ajoutez_d_abord_des_eleves_a'),
      'actionUrl' => url('/students', ['class_id' => $class['id'], 'status' => '']), 'actionLabel' => __('eleves_de_la_classe')]) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/attendance/roll')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <input type="hidden" name="period" value="<?= e($period) ?>">

  <div class="roll-head">
    <strong><?= e($class['name']) ?></strong> · <?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?> · <?= e(period_name($period)) ?>
    <?php if ($secondary && $period !== 'day'): ?>
      <select name="subject_id" class="form-select form-select-sm w-auto" aria-label="<?= e(__('matiere_de_la_seance')) ?>">
        <option value=""><?= e(__('matiere_de_la_seance_facultatif')) ?></option>
        <?php foreach ($plan as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $subjectId) ?>><?= e(subject_name($s)) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present"><?= e(__('tous_presents')) ?></button>
  </div>

  <ul class="roll-list att-list">
    <?php foreach ($students as $i => $s):
      $cur = $existing[(int) $s['id']]['status'] ?? 'present';
      $sid = (int) $s['id']; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($s['full_name']) ?></span>
        <span class="radio-row" role="radiogroup" aria-label="<?= e(__('etat')) ?> <?= e($s['full_name']) ?>">
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="p<?= $sid ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="p<?= $sid ?>"><?= e(__('present')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="a<?= $sid ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="a<?= $sid ?>"><?= e(__('absent')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="e<?= $sid ?>" value="excused"<?= checked($cur === 'excused') ?>><label class="btn st-e" for="e<?= $sid ?>"><?= e(__('justifiee')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="l<?= $sid ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="l<?= $sid ?>"><?= e(__('en_retard')) ?></label>
        </span>
        <input class="form-control form-control-sm roll-note" name="note[<?= $sid ?>]" maxlength="255" placeholder="<?= e(__('motif_remarque_facultatif')) ?>" value="<?= e($existing[$sid]['note'] ?? '') ?>">
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="sticky-bar">
    <span><b data-count="absent">0</b> <?= e(__('absent_2')) ?> <b data-count="excused">0</b> <?= e(__('justifiee_2')) ?> <b data-count="late">0</b> <?= e(__('en_retard_de')) ?> <?= count($students) ?></span>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?= e(__('enregistrer')) ?></button>
  </div>
</form>
<?php endif; ?>
