<form method="post" action="<?= e(url('/setup')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-1"><?= e(__('creer_le_compte_proprietaire_de_la')) ?></h2>
  <p class="small text-body-secondary mb-3"><?= e(__('cette_page_ne_s_affiche_qu')) ?> <code>app/config/config.php</code>.</p>
  <div class="mb-3"><label class="form-label" for="setup_key"><?= e(__('cle_d_installation')) ?></label>
    <input type="password" class="form-control" id="setup_key" name="setup_key" required dir="ltr" autocomplete="off"></div>
  <div class="mb-3"><label class="form-label" for="full_name"><?= e(__('nom_complet')) ?></label>
    <input class="form-control" id="full_name" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="username"><?= e(__('nom_d_utilisateur')) ?></label>
    <input class="form-control" id="username" name="username" required dir="ltr" autocomplete="username" value="<?= e(old('username')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="password"><?= e(__('mot_de_passe')) ?></label>
    <input type="password" class="form-control" id="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"></div>
  <div class="mb-4"><label class="form-label" for="password_confirmation"><?= e(__('confirmer_le_mot_de_passe')) ?></label>
    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
  <button class="btn btn-primary w-100" type="submit"><?= e(__('creer_le_compte')) ?></button>
</form>
