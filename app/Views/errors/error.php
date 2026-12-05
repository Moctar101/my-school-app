<div class="error-page">
  <div class="error-code"><?= (int) $code ?></div>
  <h1 class="h4 fw-bold"><?= e($title) ?></h1>
  <p class="text-body-secondary"><?= e($message) ?></p>
  <a href="<?= e(url('/')) ?>" class="btn btn-primary"><i class="bi bi-house-door"></i> <?= e(__('retour_a_l_accueil')) ?></a>
</div>
