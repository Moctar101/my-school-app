<?php
use App\Core\Session;

$flashes = Session::takeFlash();
Session::forget('_old');
$linkSchool = !sid() && !empty($school['id']) ? $school : null; // صفحة دخول مدرسة معيّنة (/s/code أو الرمز المحفوظ)
$schoolName = sid() ? school_name(__('etablissement'))
    : ($linkSchool ? school_name($linkSchool['name'], (int) $linkSchool['id']) : App\Core\Settings::platform('platform_name', __('plateforme_de_gestion_scolaire')));
$logoUrl = url('/logo') . ($linkSchool ? '?s=' . rawurlencode($linkSchool['code']) : '');
?><!doctype html>
<html lang="<?= e(locale()) ?>" dir="<?= e(App\Core\Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f5e4f">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($pageTitle ?? __('connexion')) . ' — ' . $schoolName) ?></title>
<link rel="icon" href="<?= e($logoUrl) ?>">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset(App\Core\Lang::isRtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-wrap">
  <section class="auth-panel">
    <div class="auth-brand">
      <img src="<?= e($logoUrl) ?>" alt="<?= e(__('logo')) ?> <?= e($schoolName) ?>" width="88" height="88">
      <h1><?= e($schoolName) ?></h1>
      <?php if (sid() && ($slogan = setting('school_slogan'))): ?><p><?= e($slogan) ?></p><?php elseif ($linkSchool): ?><p><?= e(__('connexion_du_personnel')) ?></p><?php elseif (!sid()): ?><p><?= e(__('eleves_absences_resultats_et_frais_au')) ?></p><?php endif; ?>
    </div>
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> py-2 small" role="alert"><?= nl2br(e($f['message'])) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </section>
  <div class="auth-lang"><?php App\Core\View::partial('lang_switch', ['cls' => 'btn btn-sm btn-outline-secondary']); ?></div>
  <p class="auth-foot"><?= e(__('connexion_chiffree_donnees_de_chaque_eta')) ?></p>
</main>
<script type="application/json" id="i18n"><?= App\Core\Lang::jsJson() ?></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
