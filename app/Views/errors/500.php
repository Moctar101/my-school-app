<!doctype html>
<html lang="<?= e(locale()) ?>" dir="<?= e(App\Core\Lang::dir()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e(__('erreur_du_serveur')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"></head>
<body class="auth-body">
<main class="auth-wrap"><section class="auth-panel text-center">
  <div class="error-code">500</div>
  <h1 class="h5"><?= e(__('une_erreur_inattendue_s_est_produite')) ?></h1>
  <p><?= e(__('l_erreur_a_ete_enregistree_automatiqueme')) ?> <strong dir="ltr"><?= e($reference ?? '') ?></strong></p>
  <a href="<?= e(url('/')) ?>"><?= e(__('retour_a_l_accueil')) ?></a>
</section></main>
</body></html>
