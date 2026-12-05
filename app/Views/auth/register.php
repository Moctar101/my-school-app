<?php if (!$open): ?>
  <div class="text-center">
    <h2 class="h5 fw-bold"><?= e(__('les_inscriptions_sont_fermees_pour_le')) ?></h2>
    <p class="text-body-secondary"><?= e(__('contactez_l_administration_de_la_platefo')) ?></p>
    <a href="<?= e(url('/login')) ?>" class="btn btn-light"><?= e(__('retour_a_la_connexion')) ?></a>
  </div>
<?php else: ?>
<form method="post" action="<?= e(url('/register')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-1"><?= e(__('inscrire_un_nouvel_etablissement')) ?></h2>
  <p class="small text-body-secondary mb-3"><?= e(__('le_compte_est_active_immediatement_avec')) ?></p>
  <div class="hp" aria-hidden="true"><label><?= e(__('emplacement')) ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

  <div class="mb-3"><label class="form-label" for="school_name"><?= e(__('nom_de_l_etablissement')) ?></label>
    <input class="form-control" id="school_name" name="school_name" required minlength="3" maxlength="150" value="<?= e(old('school_name')) ?>"></div>
  <div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label" for="stage"><?= e(__('cycle')) ?></label>
      <select class="form-select" id="stage" name="stage">
        <?php foreach (App\Models\Curriculum::stages() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, old('stage', 'primary')) ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6"><label class="form-label" for="city"><?= e(__('ville_moughataa')) ?></label>
      <input class="form-control" id="city" name="city" required maxlength="80" value="<?= e(old('city')) ?>"></div>
  </div>
  <div class="mb-3"><label class="form-label" for="school_code"><?= e(__('code_de_l_etablissement_connexion')) ?></label>
    <input class="form-control" id="school_code" name="school_code" required dir="ltr" autocapitalize="none" spellcheck="false" maxlength="20"
           pattern="[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]" placeholder="najah" value="<?= e(old('school_code')) ?>">
    <div class="form-text"><?= e(__('lettres_latines_minuscules_et_chiffres_e')) ?></div></div>
  <div class="mb-3"><label class="form-label" for="phone"><?= e(__('telephone_de_l_etablissement')) ?></label>
    <input class="form-control" id="phone" name="phone" type="tel" inputmode="tel" required dir="ltr" placeholder="4XXXXXXX" value="<?= e(old('phone')) ?>"></div>
  <hr>
  <p class="small fw-semibold mb-2"><?= e(__('compte_du_directeur')) ?></p>
  <div class="mb-3"><label class="form-label" for="full_name"><?= e(__('nom_complet')) ?></label>
    <input class="form-control" id="full_name" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="username"><?= e(__('nom_d_utilisateur_lettres_latines')) ?></label>
    <input class="form-control" id="username" name="username" required dir="ltr" autocomplete="username" pattern="[A-Za-z0-9_.\-]{3,50}" value="<?= e(old('username')) ?>"></div>
  <div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label" for="password"><?= e(__('mot_de_passe')) ?></label>
      <input type="password" class="form-control" id="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"></div>
    <div class="col-6"><label class="form-label" for="password_confirmation"><?= e(__('confirmation')) ?></label>
      <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
  </div>
  <div class="form-text mb-3">8 <?= e(__('caracteres_au_moins_melant_lettres_et')) ?></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="terms" value="1" id="terms" required>
    <label class="form-check-label small" for="terms"><?= e(__('je_certifie_l_exactitude_des_donnees')) ?></label></div>
  <button class="btn btn-primary w-100" type="submit"><?= e(__('envoyer_la_demande_d_inscription')) ?></button>
  <p class="text-center small mt-3 mb-0"><?= e(__('vous_avez_un_compte')) ?> <a href="<?= e(url('/login')) ?>"><?= e(__('connectez_vous')) ?></a></p>
</form>
<?php endif; ?>
