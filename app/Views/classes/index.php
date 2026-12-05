<?php
$isAdmin = can([1]);
$sel = null;
foreach ($years as $y) { if ((int) $y['id'] === $yearId) { $sel = $y; } }
?>
<div class="page-head">
  <div>
    <h1><?= e(__('classes_et_annees_scolaires')) ?></h1>
    <p><?= e(__('l_annee_en_cours_determine_les')) ?></p>
  </div>
  <?php if ($isAdmin): ?>
  <div class="page-actions">
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#yearModal"
            data-fill="<?= json_attr(['_action' => url('/years'), '_title' => __('nouvelle_annee_scolaire'), '_new' => 1, 'name' => ((int) date('Y')) . '-' . ((int) date('Y') + 1), 'start_year' => (int) date('Y')]) ?>">
      <i class="bi bi-calendar-plus"></i> <?= e(__('nouvelle_annee')) ?>

    </button>
  </div>
  <?php endif; ?>
</div>

<?php if (!$years): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-calendar3', 'title' => __('aucune_annee_scolaire'), 'text' => __('creez_d_abord_l_annee_scolaire')]) ?>
<?php else: ?>
<div class="year-tabs" role="tablist">
  <?php foreach ($years as $y): ?>
    <a role="tab" class="year-tab<?= (int) $y['id'] === $yearId ? ' active' : '' ?>" href="<?= e(url('/classes', ['year_id' => $y['id']])) ?>">
      <?= e($y['name']) ?><?php if ((int) $y['id'] === $currentId): ?> <span class="badge text-bg-success"><?= e(__('en_cours')) ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($sel && $isAdmin): ?>
<div class="year-bar">
  <span><?= (int) $sel['classes_count'] ?> <?= e(__('classe_s_debut_en')) ?> <?= e(month_name((int) setting('year_start_month', 10))) ?> <?= e($sel['start_year'] ?: '—') ?></span>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ((int) $sel['id'] !== $currentId): ?>
      <form method="post" action="<?= e(url('/years/' . $sel['id'] . '/current')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success"><?= e(__('definir_comme_annee_en_cours')) ?></button></form>
    <?php endif; ?>
    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#yearModal"
            data-fill="<?= json_attr(['_action' => url('/years/' . $sel['id']), '_title' => __('modifier_l_annee'), 'name' => $sel['name'], 'start_year' => $sel['start_year']]) ?>">
      <i class="bi bi-pencil"></i> <?= e(__('modifier')) ?>

    </button>
    <?php if ((int) $sel['classes_count'] === 0 && (int) $sel['id'] !== $currentId): ?>
      <form method="post" action="<?= e(url('/years/' . $sel['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_l_annee')) ?><?= e($sel['name']) ?>»<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid-2 align-start">
  <section class="panel p-0">
    <?php if (!$classes): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe_cette_annee'), 'text' => __('ajoutez_des_classes_depuis_le_formulaire')]) ?>
    <?php else: ?>
    <table class="table align-middle mb-0 table-cards">
      <thead><tr><th><?= e(__('classe')) ?></th><th><?= e(__('eleves')) ?></th><th class="text-end"><?= e(__('actions')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($classes as $c): ?>
        <tr>
          <td data-label="<?= e(__('classe')) ?>"><strong><?= e($c['name']) ?></strong>
            <small class="d-block <?= $c['level_code'] ? 'text-body-secondary' : 'text-warning' ?>"><?= $c['level_code'] ? e(App\Models\Curriculum::levelLabel($c['level_code'], $c['series'])) : __('precisez_le_niveau_pour_que_le') ?></small></td>
          <td data-label="<?= e(__('eleves')) ?>"><a href="<?= e(url('/students', ['class_id' => $c['id']])) ?>"><?= (int) $c['students_count'] ?> <?= e(__('eleve_s')) ?></a>
            <?php if ($c['monthly_fee'] !== null): ?><small class="d-block text-body-secondary"><?= e(__('frais')) ?> <?= money($c['monthly_fee']) ?></small><?php endif; ?></td>
          <td class="text-end actions">
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#classModal"
                    data-fill="<?= json_attr(['_action' => url('/classes/' . $c['id']), '_title' => __('modifier_la_classe'), 'name' => $c['name'], 'level_code' => $c['level_code'] ?: App\Models\Curriculum::guessLevel($c['name']), 'series' => $c['series'], 'monthly_fee' => $c['monthly_fee'] === null ? '' : (int) $c['monthly_fee']]) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> <?= e(__('modifier')) ?></span></button>
            <?php if ($isAdmin && (int) $c['students_count'] > 0): ?>
              <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#moveModal"
                      data-fill="<?= json_attr(['_action' => url('/classes/' . $c['id'] . '/move'), '_title' => __('transferer_les_eleves_de') . $c['name']]) ?>"><i class="bi bi-box-arrow-left"></i><span class="d-md-none"> <?= e(__('transferer')) ?></span></button>
            <?php endif; ?>
            <?php if ($isAdmin && (int) $c['students_count'] === 0): ?>
              <form method="post" action="<?= e(url('/classes/' . $c['id'] . '/delete')) ?>" class="d-inline" data-confirm="<?= e(__('supprimer_la_classe')) ?><?= e($c['name']) ?>»<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2 class="h6 fw-bold"><?= e(__('ajouter_une_classe_a')) ?> <?= e($sel['name'] ?? '') ?></h2>
    <form method="post" action="<?= e(url('/classes')) ?>" class="row g-2" data-class-form>
      <?= csrf_field() ?>
      <input type="hidden" name="school_year_id" value="<?= (int) $yearId ?>">
      <div class="col-sm-6"><label class="form-label"><?= e(__('niveau')) ?></label>
        <select class="form-select" name="level_code" required><?php foreach ($levelGroups as $g => $items): ?><optgroup label="<?= e($g) ?>"><?php foreach ($items as $k => $v): ?><option value="<?= e($k) ?>" data-series="<?= e(implode(',', array_keys(App\Models\Curriculum::seriesFor($k)))) ?>"><?= e($v) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="col-sm-6" data-series-field><label class="form-label"><?= e(__('serie_filiere')) ?></label>
        <select class="form-select" name="series" aria-label="<?= e(__('serie')) ?>"><?php foreach (App\Models\Curriculum::seriesList() as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label"><?= e(__('nom_de_la_classe')) ?></label><input class="form-control" name="name" required maxlength="50" placeholder="<?= e(__('exemple_1re_annee_a')) ?>" aria-label="<?= e(__('nom_de_la_classe')) ?>"></div>
      <?php if ($isAdmin): ?><div class="col-12"><label class="form-label"><?= e(__('frais_mensuels_de_la_classe_mru')) ?></label><input class="form-control num" type="number" min="0" step="1" name="monthly_fee" placeholder="<?= e(__('vide_frais_generaux_definis_dans_les')) ?>"></div><?php endif; ?>
      <div class="col-12"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> <?= e(__('ajouter_la_classe')) ?></button></div>
    </form>
    <p class="small text-body-secondary mt-3 mb-0"><?= e(__('en_debut_d_annee_creez_l')) ?></p>
  </section>
</div>
<?php endif; ?>

<?php /* نافذة القسم */ ?>
<div class="modal fade" id="classModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('classe')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body row g-2" data-class-form>
      <div class="col-12"><label class="form-label"><?= e(__('nom_de_la_classe')) ?></label><input class="form-control" name="name" required maxlength="50"></div>
      <div class="col-sm-6"><label class="form-label"><?= e(__('niveau')) ?></label>
        <select class="form-select" name="level_code" required><?php foreach ($levelGroups as $g => $items): ?><optgroup label="<?= e($g) ?>"><?php foreach ($items as $k => $v): ?><option value="<?= e($k) ?>" data-series="<?= e(implode(',', array_keys(App\Models\Curriculum::seriesFor($k)))) ?>"><?= e($v) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="col-sm-6" data-series-field><label class="form-label"><?= e(__('serie_filiere')) ?></label>
        <select class="form-select" name="series" aria-label="<?= e(__('serie')) ?>"><?php foreach (App\Models\Curriculum::seriesList() as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <?php if ($isAdmin): ?><div class="col-12"><label class="form-label"><?= e(__('frais_mensuels_de_la_classe_mru')) ?></label><input class="form-control num" type="number" min="0" step="1" name="monthly_fee" placeholder="<?= e(__('vide_frais_generaux_definis_dans_les')) ?>"></div><?php endif; ?>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>

<?php /* نافذة النقل */ ?>
<div class="modal fade" id="moveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('transferer_les_eleves')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <p class="small text-body-secondary"><?= e(__('classe_de')) ?> <strong><?= e(__('meme_annee')) ?></strong> = <?= e(__('transfert_les_notes_et_paiements_de')) ?>

        <?= e(__('classe_de')) ?> <strong><?= e(__('autre_annee')) ?></strong> = <?= e(__('passage_nouvelle_inscription_dans_cette')) ?></p>
      <label class="form-label"><?= e(__('qui_transferer')) ?></label>
      <select class="form-select mb-2" name="who">
        <option value="all"><?= e(__('tous_les_eleves_actuels')) ?></option>
        <option value="passed"><?= e(__('admis_seulement_decision_admis_dans_les')) ?></option>
        <option value="failed"><?= e(__('redoublants_seulement_decision_redouble')) ?></option>
      </select>
      <label class="form-label"><?= e(__('nouvelle_classe')) ?></label>
      <select class="form-select" name="target_class_id" required>
        <option value="">— <?= e(__('choisir')) ?></option>
        <?php foreach ($allClasses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?> — <?= e($c['year_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('transferer_les_eleves')) ?></button></div>
  </form></div>
</div>

<?php /* نافذة السنة */ ?>
<div class="modal fade" id="yearModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('annee_scolaire')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-7"><label class="form-label"><?= e(__('nom')) ?></label><input class="form-control" name="name" required maxlength="50" placeholder="2026-2027"></div>
        <div class="col-5"><label class="form-label"><?= e(__('annee_de_debut')) ?></label><input class="form-control num" name="start_year" type="number" min="2000" max="2100" required></div>
      </div>
      <div data-only-new>
        <label class="form-label mt-3"><?= e(__('copier_les_classes_d_une_annee')) ?></label>
        <select class="form-select" name="copy_classes_from"><option value=""><?= e(__('non')) ?></option><?php foreach ($years as $y): ?><option value="<?= (int) $y['id'] ?>"><?= e($y['name']) ?></option><?php endforeach; ?></select>
        <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="make_current" value="1" id="mkc"><label class="form-check-label" for="mkc"><?= e(__('definir_comme_annee_en_cours')) ?></label></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>
