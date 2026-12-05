<div class="page-head">
  <div>
    <h1><?= e(__('enseignants_et_affectations')) ?></h1>
    <p><?= e(__('affectez_chaque_matiere_de_la_classe')) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/users')) ?>"><i class="bi bi-person-plus"></i> <?= e(__('comptes_des_enseignants')) ?></a>
  </div>
</div>

<section class="panel mb-3">
  <h2 class="h6"><i class="bi bi-lock"></i> <?= e(__('delais_de_verrouillage_des_notes')) ?></h2>
  <p class="small text-muted"><?= e(__('apres_cette_date_l_enseignant_ne')) ?></p>
  <form method="post" action="<?= e(url('/teachers/locks')) ?>" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <input type="hidden" name="class_id" value="<?= (int) ($class['id'] ?? 0) ?>">
    <?php foreach ($terms as $t => $tl): ?>
      <div class="col-6 col-md-3">
        <label class="form-label small" for="lock<?= (int) $t ?>"><?= e(__('trimestre_2')) ?> <?= e($tl) ?>
          <?php if ($locks[$t] && today() > $locks[$t]): ?><span class="chip chip-muted"><i class="bi bi-lock-fill"></i> <?= e(__('verrouille')) ?></span><?php endif; ?></label>
        <input type="date" class="form-control" id="lock<?= (int) $t ?>" name="lock[<?= (int) $t ?>]" value="<?= e($locks[$t] ?? '') ?>">
      </div>
    <?php endforeach; ?>
    <div class="col-6 col-md-3"><button class="btn btn-primary w-100"><?= e(__('enregistrer_les_delais')) ?></button></div>
  </form>
</section>

<?php if (!$teachers): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => __('aucun_enseignant'), 'text' => __('ajoutez_les_enseignants_dans_personnel_a'),
      'actionUrl' => url('/employees'), 'actionLabel' => __('personnel')]) ?>
<?php else: ?>

<form class="filters" method="get" action="<?= e(url('/teachers')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if ($class): ?>
<form method="post" action="<?= e(url('/teachers/assign')) ?>" class="panel p-0 mb-3">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('matiere')) ?></th><th><?= e(__('enseignant_3')) ?></th><th><?= e(__('autorisation_apres_verrouillage')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($plan as $s): $a = $current[(int) $s['id']] ?? null; ?>
      <tr>
        <td data-label="<?= e(__('matiere')) ?>"><strong><?= e(subject_name($s)) ?></strong></td>
        <td data-label="<?= e(__('enseignant_3')) ?>">
          <select class="form-select form-select-sm" name="teacher[<?= (int) $s['id'] ?>]" aria-label="<?= e(__('enseignant')) ?> <?= e(subject_name($s)) ?>">
            <option value="">— <?= e(__('sans_enseignant')) ?></option>
            <?php foreach ($teachers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $a['employee_id'] ?? '') ?>><?= e($t['full_name']) ?><?= $t['username'] ? '' : __('sans_compte') ?></option><?php endforeach; ?>
          </select>
        </td>
        <td data-label="<?= e(__('autorisation')) ?>">
          <?php if ($a): $open = App\Models\Teacher::unlocked($a); ?>
            <?php if ($open): ?><span class="chip chip-good"><?= e(__('autorise_jusqu_au')) ?> <?= e(date_ar($a['unlocked_until'], true)) ?></span><?php endif; ?>
            <span class="d-inline-flex gap-1">
              <select class="form-select form-select-sm w-auto" name="hours" form="unlock<?= (int) $a['id'] ?>" aria-label="<?= e(__('duree_de_l_autorisation')) ?>">
                <?php foreach ($hours as $h): ?><option value="<?= (int) $h ?>"><?= $h < 168 ? (int) $h . __('heure_s') : __('semaine') ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-primary" form="unlock<?= (int) $a['id'] ?>"><i class="bi bi-unlock"></i> <?= e(__('autoriser')) ?></button>
              <?php if ($open): ?><button class="btn btn-sm btn-light" form="relock<?= (int) $a['id'] ?>"><i class="bi bi-lock"></i> <?= e(__('retirer_3')) ?></button><?php endif; ?>
            </span>
          <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="sticky-bar"><span><?= count($current) ?> / <?= count($plan) ?> <?= e(__('matiere_s_affectee_s')) ?></span><button class="btn btn-primary"><?= e(__('enregistrer_l_affectation')) ?></button></div>
</form>
<?php foreach ($current as $a): ?>
  <form id="unlock<?= (int) $a['id'] ?>" method="post" action="<?= e(url('/teachers/assignments/' . $a['id'] . '/unlock')) ?>" hidden><?= csrf_field() ?></form>
  <form id="relock<?= (int) $a['id'] ?>" method="post" action="<?= e(url('/teachers/assignments/' . $a['id'] . '/unlock')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="hours" value="0"></form>
<?php endforeach; ?>
<?php endif; ?>

<section class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('enseignant_3')) ?></th><th><?= e(__('specialite')) ?></th><th><?= e(__('compte')) ?></th><th><?= e(__('affectation')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($teachers as $t): $l = $load[(int) $t['id']] ?? null; ?>
      <tr>
        <td data-label="<?= e(__('enseignant_3')) ?>"><strong><?= e($t['full_name']) ?></strong></td>
        <td data-label="<?= e(__('specialite')) ?>"><?= e($t['specialty'] ?: '—') ?></td>
        <td data-label="<?= e(__('compte')) ?>"><?= $t['username'] ? '<span class="num ltr">' . e($t['username']) . '</span>' : '<span class="chip chip-muted">' . e(__('lbl.no_account')) . '</span>' ?></td>
        <td data-label="<?= e(__('affectation')) ?>"><?= $l ? __('lbl.load', ['n' => '<span class="num">' . (int) $l['n'] . '</span>', 'c' => '<span class="num">' . (int) $l['classes'] . '</span>']) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
