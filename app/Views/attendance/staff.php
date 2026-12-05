<?php $roles = ['teacher' => __('enseignant_2'), 'admin' => __('administratif'), 'accountant' => __('comptable'), 'staff' => __('agent'), 'other' => __('autres')]; ?>
<div class="page-head">
  <div><h1><?= e(__('presence_du_personnel_et_des_enseignants')) ?></h1><p><?= e(__('tout_le_monde_est_present_par_2')) ?></p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/attendance/staff', ['month' => $month, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> <?= e(__('rapport_du_mois')) ?></a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/attendance/staff')) ?>">
  <label class="date-field"><span><?= e(__('jour')) ?></span><input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" data-autosubmit></label>
  <label class="date-field"><span><?= e(__('resume_du_mois')) ?></span><input type="month" name="month" class="form-control" value="<?= e($month) ?>" data-autosubmit></label>
</form>
<?php if (!$employees): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => __('aucun_employe_actif'), 'actionUrl' => url('/employees'), 'actionLabel' => __('ajouter_des_employes')]) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/attendance/staff')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="roll-head"><strong><?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?></strong>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present"><?= e(__('tous_presents')) ?></button></div>
  <ul class="roll-list att-list">
    <?php foreach ($employees as $i => $e):
      $id = (int) $e['id']; $cur = $existing[$id]['status'] ?? 'present'; $sum = $summary[$id] ?? []; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($e['full_name']) ?> <small class="text-body-secondary">· <?= e($roles[$e['role']] ?? $e['role']) ?>
          <?php if ($sum): ?> · <?= e(__('ce_mois_ci')) ?> <?= (int) ($sum['absent'] ?? 0) ?> <?= e(__('a')) ?> <?= (int) ($sum['excused'] ?? 0) ?> <?= e(__('j')) ?> <?= (int) ($sum['late'] ?? 0) ?> <?= e(__('r')) ?><?php endif; ?></small></span>
        <span class="radio-row">
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sp<?= $id ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="sp<?= $id ?>"><?= e(__('present')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sa<?= $id ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="sa<?= $id ?>"><?= e(__('absent')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="se<?= $id ?>" value="excused"<?= checked($cur === 'excused') ?>><label class="btn st-e" for="se<?= $id ?>"><?= e(__('justifiee')) ?></label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sl<?= $id ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="sl<?= $id ?>"><?= e(__('en_retard')) ?></label>
        </span>
        <input class="form-control form-control-sm roll-note" name="note[<?= $id ?>]" maxlength="255" placeholder="<?= e(__('remarque')) ?>" value="<?= e($existing[$id]['note'] ?? '') ?>">
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sticky-bar">
    <span><b data-count="absent">0</b> <?= e(__('absent_2')) ?> <b data-count="excused">0</b> <?= e(__('justifiee_2')) ?> <b data-count="late">0</b> <?= e(__('en_retard')) ?></span>
    <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?= e(__('enregistrer')) ?></button>
  </div>
</form>
<?php endif; ?>
