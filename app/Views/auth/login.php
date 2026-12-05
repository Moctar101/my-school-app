<?php if (!empty($announcement)): ?>
  <div class="alert alert-info py-2 small" role="status"><?= e($announcement) ?></div>
<?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" class="auth-form" autocomplete="on" novalidate data-remember-code>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-3"><?= e(__('connexion')) ?></h2>
  <div class="mb-3">
    <label for="school_code" class="form-label"><?= e(__('code_de_l_etablissement')) ?></label>
    <input type="text" id="school_code" name="school_code" class="form-control form-control-lg" maxlength="20"
           autocomplete="organization" autocapitalize="none" spellcheck="false" dir="ltr" value="<?= e($schoolCode ?? '') ?>"<?= empty($schoolCode) ? ' autofocus' : '' ?>>
    <div class="form-text"><?= e(__('le_directeur_vous_le_communique_il')) ?></div>
  </div>
  <div class="mb-3">
    <label for="username" class="form-label"><?= e(__('nom_d_utilisateur')) ?></label>
    <input type="text" id="username" name="username" class="form-control form-control-lg" required maxlength="100"
           autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr" value="<?= e(old('username')) ?>"<?= empty($schoolCode) ? '' : ' autofocus' ?>>
  </div>
  <div class="mb-3">
    <label for="password" class="form-label"><?= e(__('mot_de_passe')) ?></label>
    <div class="input-group input-group-lg">
      <input type="password" id="password" name="password" class="form-control" required maxlength="128" autocomplete="current-password" dir="ltr">
      <button type="button" class="btn btn-outline-secondary" data-action="toggle-password" data-target="password" aria-label="<?= e(__('afficher_le_mot_de_passe')) ?>"><i class="bi bi-eye"></i></button>
    </div>
  </div>
  <div class="form-check mb-4">
    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
    <label class="form-check-label" for="remember"><?= e(__('se_souvenir_de_moi_30_jours')) ?></label>
    <div class="form-text"><?= e(__('sur_votre_telephone_personnel_uniquement')) ?></div>
  </div>
  <button type="submit" class="btn btn-primary btn-lg w-100"><?= e(__('se_connecter')) ?></button>
  <?php if (!empty($registrationOpen)): ?>
    <p class="text-center small mt-3 mb-0"><?= e(__('votre_etablissement_n_est_pas_encore')) ?> <a href="<?= e(url('/register')) ?>"><?= e(__('inscrivez_votre_etablissement')) ?></a></p>
  <?php endif; ?>
</form>
