<div class="page-head">
  <div><h1><?= e(__('parametres')) ?></h1><p><?= e(__('ces_donnees_figurent_sur_les_recus')) ?></p></div>
</div>

<form method="post" action="<?= e(url('/settings')) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend><?= e(__('etablissement')) ?></legend>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="sn"><?= e(__('nom_de_l_etablissement')) ?></label><input class="form-control" id="sn" name="school_name" required maxlength="150" value="<?= e($s['school_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="snf"><?= e(__('nom_en_francais')) ?></label><input class="form-control" id="snf" name="school_name_fr" dir="ltr" maxlength="150" value="<?= e($s['school_name_fr']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="ss"><?= e(__('devise')) ?></label><input class="form-control" id="ss" name="school_slogan" maxlength="150" value="<?= e($s['school_slogan']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="dn"><?= e(__('nom_du_directeur_pour_les_bulletins')) ?></label><input class="form-control" id="dn" name="director_name" maxlength="150" value="<?= e($s['director_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="sp"><?= e(__('telephone')) ?></label><input class="form-control" id="sp" name="school_phone" maxlength="60" value="<?= e($s['school_phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="sa"><?= e(__('adresse')) ?></label><input class="form-control" id="sa" name="school_address" maxlength="200" value="<?= e($s['school_address']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="dr"><?= e(__('direction_regionale_de_l_education_dren')) ?></label><input class="form-control" id="dr" name="dren" maxlength="100" value="<?= e($s['dren']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="id"><?= e(__('inspection_departementale_iden')) ?></label><input class="form-control" id="id" name="iden" maxlength="100" value="<?= e($s['iden']) ?>"></div>
      <div class="col-12">
        <label class="form-label"><?= e(__('logo_3')) ?></label>
        <div class="photo-field">
          <div class="photo-preview square" id="logoPreview"><img src="<?= e(url('/logo')) ?>" alt="<?= e(__('logo_actuel')) ?>"></div>
          <div><input type="file" class="form-control" name="logo" accept="image/png,image/jpeg,image/webp" data-keep-png data-preview="logoPreview" aria-label="<?= e(__('logo_2')) ?>"><div class="form-text"><?= e(__('png_a_fond_transparent_de_preference')) ?></div></div>
        </div>
      </div>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= e(__('annee_scolaire_et_frais')) ?></legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="cy"><?= e(__('annee_en_cours')) ?></label>
        <select class="form-select" id="cy" name="current_year_id"><option value=""><?= e(__('annee_la_plus_recente')) ?></option><?php foreach ($years as $y): ?><option value="<?= (int) $y['id'] ?>"<?= selected($y['id'], $s['current_year_id']) ?>><?= e($y['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="ysm"><?= e(__('mois_de_rentree')) ?></label>
        <select class="form-select" id="ysm" name="year_start_month"><?php foreach (month_names() as $n => $m): ?><option value="<?= $n ?>"<?= selected($n, $s['year_start_month']) ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="ymc"><?= e(__('nombre_de_mois_payants')) ?></label><input class="form-control num" type="number" id="ymc" name="year_months_count" min="1" max="12" value="<?= e($s['year_months_count']) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="mf"><?= e(__('frais_mensuels_par_defaut')) ?></label><input class="form-control num" type="number" id="mf" name="monthly_fee" min="0" value="<?= e($s['monthly_fee']) ?>"><div class="form-text"><?= e(__('s_appliquent_a_tous_les_eleves')) ?></div></div>
      <div class="col-md-4"><label class="form-label" for="ld"><?= e(__('dernier_jour_de_paiement_sans_retard')) ?></label><input class="form-control num" type="number" id="ld" name="late_day" min="1" max="28" value="<?= e($s['late_day']) ?>"></div>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= e(__('evaluation_et_resultats')) ?></legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="stage"><?= e(__('cycles_de_l_etablissement')) ?></label>
        <select class="form-select" id="stage" name="stage"><?php foreach (App\Models\Curriculum::stages() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $school['stage'] ?? 'primary') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="gs"><?= e(__('la_moyenne_du_fondamental_est_calculee')) ?></label>
        <select class="form-select" id="gs" name="grade_scale"><option value="20"<?= selected('20', $s['grade_scale']) ?>>20</option><option value="10"<?= selected('10', $s['grade_scale']) ?>>10</option></select></div>
      <div class="col-md-4"><label class="form-label" for="pp"><?= e(__('moyenne_de_passage_au_fondamental')) ?></label><input class="form-control num" type="number" step="0.25" min="0" max="20" id="pp" name="primary_pass" value="<?= e($s['primary_pass']) ?>" placeholder="<?= e(__('moitie_du_bareme')) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="sp2"><?= e(__('moyenne_de_passage_au_college_et')) ?></label><input class="form-control num" type="number" step="0.25" min="0" max="20" id="sp2" name="secondary_pass" value="<?= e($s['secondary_pass']) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="cw"><?= e(__('poids_de_la_composition_par_rapport')) ?></label><input class="form-control num" type="number" step="0.5" min="0" max="5" id="cw" name="comp_weight" value="<?= e($s['comp_weight']) ?>">
        <div class="form-text">2 <?= e(__('signifie_moyenne_de_la_matiere_moyenne')) ?></div></div>
      <div class="col-12"><span class="form-label d-block"><?= e(__('poids_de_chaque_trimestre_dans_la')) ?></span>
        <div class="row g-2">
          <?php foreach (array_values(App\Models\Result::terms()) as $i => $t): ?>
            <div class="col-4"><label class="form-label small" for="tw<?= $i + 1 ?>"><?= e(__('trimestre_2')) ?> <?= e($t) ?></label>
              <input class="form-control num" type="number" step="0.5" min="0" max="5" id="tw<?= $i + 1 ?>" name="term_w<?= $i + 1 ?>" value="<?= e($s['term_w' . ($i + 1)]) ?>"></div>
          <?php endforeach; ?>
        </div>
        <div class="form-text">1 <?= e(__('t_1_1_moyenne_simple_par_defaut')) ?></div></div>
      <div class="col-12"><span class="form-label d-block fw-semibold"><?= e(__('doclang.title')) ?></span>
        <div class="row g-2">
          <?php foreach (['primary' => 'doclang.primary', 'secondary' => 'doclang.secondary'] as $st => $lbl): ?>
            <div class="col-md-6"><label class="form-label small" for="tl-<?= e($st) ?>"><?= e(__($lbl)) ?></label>
              <select class="form-select" id="tl-<?= e($st) ?>" name="transcript_lang_<?= e($st) ?>">
                <?php foreach (App\Core\DocLang::MODES as $m => $k): ?><option value="<?= e($m) ?>"<?= selected($m, $s['transcript_lang_' . $st]) ?>><?= e(__($k)) ?></option><?php endforeach; ?>
              </select></div>
          <?php endforeach; ?>
        </div>
        <div class="form-text"><?= e(__('doclang.help')) ?></div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend><?= e(__('archives')) ?></legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="pad"><?= e(__('suppression_definitive_apres_archivage_j')) ?></label>
        <input class="form-control num" type="number" min="0" max="3650" id="pad" name="purge_after_days" value="<?= e($s['purge_after_days']) ?>">
        <div class="form-text"><?= e(__('l_eleve_ou_l_employe_archive')) ?></div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend><?= e(__('messages_whatsapp_aux_parents')) ?></legend>
    <p class="form-text mt-0"><?= e(__('le_message_s_ouvre_pret_dans')) ?>

      <code>{guardian}</code> <code>{student}</code> <code>{class}</code> <code>{months}</code> <code>{amount}</code> <code>{date}</code> <code>{school}</code></p>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="war"><?= e(__('rappel_des_frais_impayes')) ?></label><textarea class="form-control" id="war" name="wa_reminder" rows="4" maxlength="600"><?= e($s['wa_reminder']) ?></textarea></div>
      <div class="col-md-6"><label class="form-label" for="waa"><?= e(__('avis_d_absence')) ?></label><textarea class="form-control" id="waa" name="wa_absence" rows="4" maxlength="600"><?= e($s['wa_absence']) ?></textarea></div>
    </div>
  </fieldset>
  <div class="form-actions"><button class="btn btn-primary"><i class="bi bi-check2"></i> <?= e(__('enregistrer_les_parametres')) ?></button></div>
</form>
