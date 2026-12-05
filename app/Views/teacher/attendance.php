<div class="page-head">
  <div>
    <h1><?= e(__('absences_de_la_seance')) ?></h1>
    <p><?= e(__('tout_le_monde_est_present_par_3')) ?></p>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/teacher/attendance')) ?>">
  <select name="a" class="form-select" data-autosubmit aria-label="<?= e(__('classe_et_matiere')) ?>">
    <?php foreach ($mine as $m): ?><option value="<?= (int) $m['id'] ?>"<?= selected($m['class_id'] . ':' . $m['subject_id'], ($class['id'] ?? '') . ':' . ($subject['id'] ?? '')) ?>><?= e($m['class_name'] . ' — ' . $m['subject_name']) ?></option><?php endforeach; ?>
  </select>
  <?php if ($class): ?>
  <input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" min="<?= e(date('Y-m-d', strtotime('-7 days'))) ?>" data-autosubmit aria-label="<?= e(__('date')) ?>">
  <select name="period" class="form-select" data-autosubmit aria-label="<?= e(__('seance_2')) ?>">
    <?php foreach ($periods as $p): ?><option value="<?= e($p) ?>"<?= selected($p, $period) ?>><?= e(period_name($p)) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
</form>

<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-easel', 'title' => __('aucune_affectation_pour_l_instant'), 'text' => __('le_directeur_vous_affecte_vos_classes_2')]) ?>
<?php else: ?>
<?php if (!empty($ttNow)): ?><p class="small text-success mb-2" data-tt-now><i class="bi bi-calendar-week"></i> <?= e(__('tt.from_timetable', ['n' => $ttNow['num'], 'start' => $ttNow['start'], 'end' => $ttNow['end']])) ?></p><?php endif; ?>

<?php if ($absentees): ?>
<section class="panel absentees mb-3">
  <h2 class="h6"><i class="bi bi-whatsapp"></i> <?= e(__('prevenir_les_parents')) ?> <?= count($absentees) ?></h2>
  <ul class="list-unstyled mb-0">
    <?php foreach ($absentees as $ab): ?>
      <li>
        <span><?= e($ab['name']) ?> <span class="chip <?= $ab['status'] === 'late' ? 'chip-muted' : 'chip-bad' ?>"><?= $ab['status'] === 'late' ? __('en_retard') : __('absent') ?></span></span>
        <?php if ($ab['wa']): ?>
          <a class="btn btn-sm btn-success" href="<?= e($ab['wa']) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(__('whatsapp_du_parent')) ?></a>
        <?php else: ?>
          <span class="small text-muted"><?= e(__('aucun_telephone_valide_pour_le_parent')) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => __('aucun_eleve_dans_cette_classe')]) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/teacher/attendance')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>">
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <input type="hidden" name="period" value="<?= e($period) ?>">
  <div class="roll-head">
    <strong><?= e($class['name']) ?></strong> · <?= e(subject_name($subject)) ?> · <?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?> · <?= e(period_name($period)) ?>
    <?php if ($saved): ?><span class="chip chip-good"><?= e(__('enregistree')) ?></span><?php endif; ?>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present"><?= e(__('tous_presents')) ?></button>
  </div>
  <ul class="roll-list att-list">
    <?php foreach ($students as $i => $s): $sid = (int) $s['id']; $cur = $existing[$sid] ?? 'present'; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($s['full_name']) ?></span>
        <?php if ($cur === 'excused'): ?>
          <span class="chip"><?= e(__('absence_justifiee_administration')) ?></span><input type="hidden" name="status[<?= $sid ?>]" value="excused">
        <?php else: ?>
        <span class="radio-row" role="radiogroup" aria-label="<?= e(__('etat')) ?> <?= e($s['full_name']) ?>">
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="p<?= $sid ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="p<?= $sid ?>"><?= e(__('present')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="a<?= $sid ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="a<?= $sid ?>"><?= e(__('absent')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="l<?= $sid ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="l<?= $sid ?>"><?= e(__('en_retard')) ?></label>
        </span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sticky-bar">
    <span><b data-count="absent">0</b> <?= e(__('absent_2')) ?> <b data-count="late">0</b> <?= e(__('en_retard_de')) ?> <?= count($students) ?></span>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?= e(__('enregistrer_la_seance')) ?></button>
  </div>
</form>
<?php endif; ?>
<?php endif; ?>
