<div class="page-head"><div><h1><?= e(__('parametres_de_la_plateforme')) ?></h1><p><?= e(__('affiche_aux_etablissements_sur_les_pages')) ?></p></div></div>
<form method="post" action="<?= e(url('/platform/settings')) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend><?= e(__('identite_et_contact')) ?></legend>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label"><?= e(__('nom_de_la_plateforme')) ?></label><input class="form-control" name="platform_name" required maxlength="120" value="<?= e($s['platform_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('e_mail')) ?></label><input class="form-control" name="platform_email" dir="ltr" maxlength="120" value="<?= e($s['platform_email']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('telephone')) ?></label><input class="form-control num" name="platform_phone" dir="ltr" maxlength="40" value="<?= e($s['platform_phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('whatsapp_avec_l_indicatif_international')) ?></label><input class="form-control num" name="platform_whatsapp" dir="ltr" maxlength="40" placeholder="222XXXXXXXX" value="<?= e($s['platform_whatsapp']) ?>"></div>
      <div class="col-12"><label class="form-label"><?= e(__('logo_de_la_plateforme')) ?></label>
        <div class="photo-field"><div class="photo-preview square" id="plogo"><img src="<?= e(url('/logo')) ?>" alt=""></div>
          <input type="file" class="form-control w-auto" name="logo" accept="image/png,image/jpeg,image/webp" data-keep-png data-preview="plogo" aria-label="<?= e(__('logo_2')) ?>"></div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend><?= e(__('inscription_et_abonnement')) ?></legend>
    <div class="row g-3">
      <div class="col-md-4"><div class="form-check form-switch mt-md-4"><input class="form-check-input" type="checkbox" name="registration_open" value="1" id="ro"<?= checked($s['registration_open'] === '1') ?>><label class="form-check-label" for="ro"><?= e(__('auto_inscription_des_etablissements_ouve')) ?></label></div></div>
      <div class="col-md-4"><label class="form-label"><?= e(__('jours_de_periode_d_essai')) ?></label><input class="form-control num" type="number" name="trial_days" min="0" max="365" value="<?= e($s['trial_days']) ?>"></div>
      <div class="col-12"><label class="form-label"><?= e(__('tarifs_et_mode_de_paiement_affiches')) ?></label>
        <textarea class="form-control" name="price_text" rows="3" maxlength="500" placeholder="<?= e(__('exemple_3000_mru_par_trimestre_paiement')) ?>"><?= e($s['price_text']) ?></textarea></div>
    </div>
  </fieldset>
  <fieldset>
    <legend><?= e(__('annonces_et_maintenance')) ?></legend>
    <div class="row g-3">
      <div class="col-12"><label class="form-label"><?= e(__('annonce_affichee_a_tous_les_etablissemen')) ?></label><input class="form-control" name="announcement" maxlength="500" value="<?= e($s['announcement']) ?>"></div>
      <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="maintenance" value="1" id="mt"<?= checked($s['maintenance'] === '1') ?>><label class="form-check-label" for="mt"><strong><?= e(__('mode_maintenance')) ?></strong> — <?= e(__('bloque_la_connexion_de_tous_les')) ?></label></div></div>
      <div class="col-12"><label class="form-label"><?= e(__('message_de_maintenance')) ?></label><input class="form-control" name="maintenance_message" maxlength="500" value="<?= e($s['maintenance_message']) ?>"></div>
    </div>
  </fieldset>
  <div class="form-actions"><button class="btn btn-primary"><i class="bi bi-check2"></i> <?= e(__('enregistrer')) ?></button></div>
</form>
