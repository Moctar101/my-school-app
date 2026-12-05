<?php
$editing = !empty($s['id']);
$v = static fn(string $k) => old($k, $s[$k] ?? '');
$action = $editing ? url('/students/' . $s['id']) : url('/students');
?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e($editing ? url('/students/' . $s['id']) : url('/students')) ?>"><i class="bi bi-arrow-right"></i> <?= $editing ? __('dossier_de_l_eleve') : __('eleves') ?></a>
    <h1><?= $editing ? __('modifier_2') . e($s['full_name']) : __('ajouter_un_eleve') ?></h1>
  </div>
</div>

<?php if (!$classes): ?>
  <div class="alert alert-warning"><?= e(__('il_faut_creer_au_moins_une')) ?> <a href="<?= e(url('/classes')) ?>"><?= e(__('gerer_les_classes')) ?></a></div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend><?= e(__('identite')) ?></legend>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="full_name"><?= e(__('nom_complet')) ?> <span class="req">*</span></label>
        <input class="form-control" id="full_name" name="full_name" required minlength="3" maxlength="150" value="<?= e($v('full_name')) ?>">
      </div>
      <div class="col-md-4">
        <span class="form-label d-block"><?= e(__('sexe')) ?> <span class="req">*</span></span>
        <div class="seg" role="radiogroup" aria-label="<?= e(__('sexe')) ?>">
          <input type="radio" class="btn-check" name="gender" id="g-m" value="male"<?= checked($v('gender') !== 'female') ?>>
          <label class="btn" for="g-m"><?= e(__('masculin')) ?></label>
          <input type="radio" class="btn-check" name="gender" id="g-f" value="female"<?= checked($v('gender') === 'female') ?>>
          <label class="btn" for="g-f"><?= e(__('feminin')) ?></label>
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="birth_date"><?= e(__('date_de_naissance')) ?></label>
        <input type="date" class="form-control" id="birth_date" name="birth_date" max="<?= e(today()) ?>" value="<?= e($v('birth_date')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="national_id"><?= e(__('numero_national_nni')) ?></label>
        <input class="form-control num" id="national_id" name="national_id" inputmode="numeric" pattern="\d{10}" maxlength="10" dir="ltr" value="<?= e($v('national_id')) ?>" data-digits>
        <div class="form-text">10 <?= e(__('chiffres_facultatif_beaucoup_d_eleves_du')) ?></div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="school_number"><?= e(__('matricule')) ?> <span class="req">*</span></label>
        <input class="form-control num" id="school_number" name="school_number" inputmode="numeric" maxlength="12" required dir="ltr" value="<?= e($v('school_number')) ?>" data-digits>
      </div>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= e(__('scolarite')) ?></legend>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="class_id"><?= e(__('classe')) ?> <span class="req">*</span></label>
        <select class="form-select" id="class_id" name="class_id" required>
          <option value="">— <?= e(__('choisir_la_classe')) ?></option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $v('class_id')) ?>><?= e($c['name']) ?><?= isset($c['year_name']) && $editing ? ' — ' . e($c['year_name']) : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <?php if ($editing && !empty($s['year_name'])): ?><div class="form-text mt-2"><?= e(__('inscription_de_l_annee')) ?> <?= e($s['year_name']) ?>. <?= e(__('pour_passer_a_une_autre_annee')) ?></div><?php endif; ?>
  </fieldset>

  <fieldset>
    <legend><?= e(__('parents_tuteurs')) ?></legend>
    <?php foreach ([1 => '', 2 => '2'] as $n => $k): ?>
    <div class="row g-3<?= $n === 2 ? ' mt-1' : '' ?>">
      <div class="col-12"><b class="small text-muted"><?= e(__('parent_tuteur')) ?> <?= $n === 1 ? __('premier') : __('second_facultatif') ?></b></div>
      <div class="col-md-5">
        <label class="form-label" for="guardian<?= $k ?>_name"><?= e(__('nom')) ?></label>
        <input class="form-control" id="guardian<?= $k ?>_name" name="guardian<?= $k ?>_name" maxlength="150" value="<?= e($v("guardian{$k}_name")) ?>">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="guardian<?= $k ?>_relation"><?= e(__('lien_de_parente')) ?></label>
        <select class="form-select" id="guardian<?= $k ?>_relation" name="guardian<?= $k ?>_relation">
          <option value="">—</option>
          <?php foreach (\App\Models\Student::relations() as $rk => $rl): ?><option value="<?= e($rk) ?>"<?= selected($rk, $v("guardian{$k}_relation")) ?>><?= e($rl) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4">
        <label class="form-label" for="guardian<?= $k ?>_phone"><?= e(__('telephone')) ?></label>
        <input type="tel" class="form-control num" id="guardian<?= $k ?>_phone" name="guardian<?= $k ?>_phone" inputmode="tel" maxlength="13" dir="ltr" placeholder="4XXXXXXX" value="<?= e($v("guardian{$k}_phone")) ?>">
      </div>
    </div>
    <?php endforeach; ?>
    <div class="mt-3">
      <span class="form-label d-block"><?= e(__('tuteur_principal_pour_whatsapp_et_les')) ?></span>
      <div class="seg" role="radiogroup" aria-label="<?= e(__('tuteur_principal')) ?>">
        <input type="radio" class="btn-check" name="primary_guardian" id="pg1" value="1"<?= checked((int) $v('primary_guardian') !== 2) ?>>
        <label class="btn" for="pg1"><?= e(__('premier')) ?></label>
        <input type="radio" class="btn-check" name="primary_guardian" id="pg2" value="2"<?= checked((int) $v('primary_guardian') === 2) ?>>
        <label class="btn" for="pg2"><?= e(__('second')) ?></label>
      </div>
    </div>
  </fieldset>

  <?php if (can([1])): ?>
  <fieldset>
    <legend><?= e(__('frais_mensuels')) ?></legend>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="monthly_fee"><?= e(__('frais_particuliers_de_l_eleve_mru')) ?></label>
        <input type="number" class="form-control num" id="monthly_fee" name="monthly_fee" min="0" step="1" value="<?= e($v('monthly_fee') === null || $v('monthly_fee') === '' ? '' : (int) $v('monthly_fee')) ?>" placeholder="<?= e(__('frais_de_la_classe')) ?>">
        <div class="form-text"><?= e(__('laissez_vide_pour_appliquer_les_frais')) ?><b>0</b> = <?= e(__('exonere_2')) ?></div>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="fee_note"><?= e(__('motif_de_la_reduction_ou_de')) ?></label>
        <input class="form-control" id="fee_note" name="fee_note" maxlength="100" value="<?= e($v('fee_note')) ?>" placeholder="<?= e(__('exemple_reduction_fratrie_bourse_enfant')) ?>">
      </div>
    </div>
  </fieldset>
  <?php endif; ?>

  <fieldset>
    <legend><?= e(__('photo')) ?></legend>
    <div class="photo-field">
      <div class="photo-preview" id="photoPreview">
        <?php if ($editing && !empty($s['photo'])): ?>
          <img src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="<?= e(__('photo_de_l_eleve')) ?>">
        <?php else: ?>
          <i class="bi bi-person" aria-hidden="true"></i>
        <?php endif; ?>
      </div>
      <div>
        <input type="file" class="form-control" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photoPreview" aria-label="<?= e(__('photo_de_l_eleve')) ?>">
        <div class="form-text"><?= e(__('photo_directement_depuis_le_telephone_el')) ?></div>
        <?php if ($editing && !empty($s['photo'])): ?>
          <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="rmp"><label class="form-check-label" for="rmp"><?= e(__('supprimer_la_photo_actuelle')) ?></label></div>
        <?php endif; ?>
      </div>
    </div>
  </fieldset>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $editing ? __('enregistrer_les_modifications') : __('enregistrer_l_eleve') ?></button>
    <?php if (!$editing): ?>
      <button type="submit" name="add_another" value="1" class="btn btn-outline-primary"><?= e(__('enregistrer_et_en_ajouter_un_autre')) ?></button>
    <?php endif; ?>
    <a href="<?= e($editing ? url('/students/' . $s['id']) : url('/students')) ?>" class="btn btn-light"><?= e(__('annuler')) ?></a>
  </div>
</form>
