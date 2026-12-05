<?php
use App\Core\Session;

$u = user();
$nav = require BASE_PATH . '/app/Views/partials/nav.php';
$path = current_path();

// العنصر النشط = أطول رابط يطابق بداية المسار الحالي
$activeHref = '/';
foreach ($nav as $g) {
    foreach ($g['items'] as [$href]) {
        if (($path === $href || str_starts_with($path, rtrim($href, '/') . '/')) && strlen($href) > strlen($activeHref)) {
            $activeHref = $href;
        }
    }
}
$ownerMode = App\Core\Auth::isOwner() && !App\Core\Tenant::impersonating();
$schoolName = $ownerMode ? App\Core\Settings::platform('platform_name', __('plateforme')) : school_name(__('etablissement'));
$school = App\Core\Tenant::school();
$daysLeft = $school ? App\Core\Tenant::daysLeft($school) : null;
$announcement = App\Core\Settings::platform('announcement', '');
$flashes = Session::takeFlash();
Session::forget('_old');

// أهم 4 روابط لشريط الهاتف حسب الدور
$mobile = $ownerMode ? [['/platform', 'bi-speedometer2', __('tableau_de_bord')], ['/platform/schools', 'bi-buildings', __('etablissements')], ['/platform/subscriptions', 'bi-credit-card', __('abonnements')], ['/platform/logs', 'bi-bug', __('erreurs_2')]] : match ($u['role_id'] ?? 0) {
    4 => [['/teacher', 'bi-house-door', __('mon_espace')], ['/teacher/attendance', 'bi-calendar2-check', __('absences')], ['/teacher/grades', 'bi-pencil-square', __('notes')], ['/profile', 'bi-person-gear', __('mon_compte')]],
    3 => [['/', 'bi-house-door', __('accueil')], ['/payments', 'bi-cash-coin', __('frais_2')], ['/payments/create', 'bi-plus-circle', __('paiement')], ['/expenses', 'bi-wallet2', __('depenses')]],
    2 => [['/', 'bi-house-door', __('accueil')], ['/students', 'bi-people', __('eleves')], ['/attendance/roll', 'bi-calendar2-check', __('absences')], ['/results/entry', 'bi-pencil-square', __('notes')]],
    default => [['/', 'bi-house-door', __('accueil')], ['/students', 'bi-people', __('eleves')], ['/payments', 'bi-cash-coin', __('frais_2')], ['/attendance/roll', 'bi-calendar2-check', __('absences')]],
};
?><!doctype html>
<html lang="<?= e(locale()) ?>" dir="<?= e(App\Core\Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f5e4f">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' — ' . $schoolName : $schoolName) ?></title>
<link rel="icon" href="<?= e(url('/logo')) ?>">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset(App\Core\Lang::isRtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(base_path_url()) ?>">
<a class="skip-link" href="#main"><?= e(__('aller_au_contenu')) ?></a>

<aside class="sidebar" id="sidebar" aria-label="<?= e(__('menu_principal')) ?>">
  <div class="sidebar-brand">
    <img src="<?= e(url('/logo')) ?>" alt="" width="40" height="40">
    <div>
      <strong><?= e($schoolName) ?></strong>
      <small><?= $ownerMode ? __('tableau_de_bord_proprietaire') : e(\App\Models\SchoolYear::current()['name'] ?? '') ?></small>
    </div>
    <button type="button" class="btn-icon d-lg-none ms-auto" data-action="close-sidebar" aria-label="<?= e(__('fermer_le_menu')) ?>"><i class="bi bi-x-lg"></i></button>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($nav as $g):
        $items = array_filter($g['items'], static fn($i) => can($i[3]));
        if (!$items) { continue; } ?>
      <?php if ($g['group']): ?><div class="nav-group"><?= e($g['group']) ?></div><?php endif; ?>
      <?php foreach ($items as [$href, $icon, $label]): ?>
        <a class="nav-item<?= $href === $activeHref ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $href === $activeHref ? ' aria-current="page"' : '' ?>>
          <i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <a class="user-chip" href="<?= e(url('/profile')) ?>">
      <span class="avatar"><?= e(initials($u['full_name'] ?: $u['username'])) ?></span>
      <span><strong><?= e($u['full_name'] ?: $u['username']) ?></strong><small><?= e(role_label($u['role_id'])) ?></small></span>
    </a>
    <div class="d-flex gap-1">
      <?php App\Core\View::partial('lang_switch'); ?>
      <button type="button" class="btn-icon" data-action="toggle-theme" aria-label="<?= e(__('basculer_le_mode_sombre')) ?>" title="<?= e(__('mode_sombre_clair')) ?>"><i class="bi bi-moon-stars"></i></button>
      <form method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn-icon" aria-label="<?= e(__('se_deconnecter')) ?>" title="<?= e(__('se_deconnecter')) ?>"><i class="bi bi-box-arrow-left"></i></button>
      </form>
    </div>
  </div>
</aside>
<div class="sidebar-backdrop" data-action="close-sidebar"></div>

<div class="shell">
  <header class="topbar d-lg-none">
    <button type="button" class="btn-icon" data-action="open-sidebar" aria-label="<?= e(__('ouvrir_le_menu')) ?>" aria-controls="sidebar"><i class="bi bi-list"></i></button>
    <span class="topbar-title"><?= e($pageTitle ?? $schoolName) ?></span>
    <?php App\Core\View::partial('lang_switch'); ?>
    <img src="<?= e(url('/logo')) ?>" alt="" width="32" height="32" class="topbar-logo">
  </header>

  <?php if (App\Core\Tenant::impersonating()): ?>
    <div class="support-bar">
      <span><i class="bi bi-headset"></i> <?= e(__('mode_support_vous_etes_dans')) ?><?= e($school['name'] ?? '') ?>» <?= e(__('avec_les_droits_de_directeur')) ?></span>
      <form method="post" action="<?= e(url('/platform/leave')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= e(__('retour_au_tableau_de_bord_de')) ?></button></form>
    </div>
  <?php endif; ?>
  <main id="main" class="main" tabindex="-1">
    <?php if ($announcement !== '' && !$ownerMode): ?>
      <div class="alert alert-info announce" role="status"><i class="bi bi-megaphone"></i> <?= e($announcement) ?></div>
    <?php endif; ?>
    <?php if (!$ownerMode && $school && App\Core\Tenant::readOnly()): ?>
      <div class="alert alert-danger readonly-bar" role="status"><i class="bi bi-lock"></i>
        <b><?= e(__('abonnement_de_l_etablissement_expire_2')) ?></b> <?= e(__('le_compte_est_en_mode')) ?> <b><?= e(__('lecture_impression_et_export_uniquement')) ?></b> <?= e(__('jusqu_au_2')) ?> <b><?= e(date_ar(App\Core\Tenant::lockDate($school))) ?></b><?= e(__('puis_il_sera_bloque_jusqu_au')) ?>

        <?php if (can([1, 2, 3])): ?><a href="<?= e(url('/subscription')) ?>"><?= e(__('renouveler_l_abonnement')) ?></a><?php endif; ?></div>
    <?php elseif (!$ownerMode && $daysLeft !== null && $daysLeft <= 7 && can([1])): ?>
      <div class="alert alert-warning" role="status"><i class="bi bi-hourglass-split"></i>
        <?= $daysLeft > 0 ? __('l_abonnement_de_l_etablissement_expire') . (int) $daysLeft . __('jour_s') : __('l_abonnement_de_l_etablissement_expire_2') ?>
        <a href="<?= e(url('/subscription')) ?>"><?= e(__('details_du_renouvellement')) ?></a></div>
    <?php endif; ?>
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show flash" role="alert">
        <?= nl2br(e($f['message'])) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(__('fermer')) ?>"></button>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
</div>

<nav class="bottom-nav d-lg-none" aria-label="<?= e(__('liens_rapides')) ?>">
  <?php foreach ($mobile as [$href, $icon, $label]): ?>
    <a href="<?= e(url($href)) ?>" class="<?= $href === $activeHref ? 'active' : '' ?>"><i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  <button type="button" data-action="open-sidebar"><i class="bi bi-grid"></i><span><?= e(__('plus')) ?></span></button>
</nav>

<?php /* نافذة تأكيد موحدة */ ?>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-body p-4">
        <h2 class="h6 fw-bold mb-2" id="confirmTitle"><?= e(__('confirmation_2')) ?></h2>
        <p class="mb-0 text-body-secondary" id="confirmText"></p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button>
        <button type="button" class="btn btn-danger" id="confirmOk"><?= e(__('oui_continuer')) ?></button>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script type="application/json" id="i18n"><?= App\Core\Lang::jsJson() ?></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $js): ?><script src="<?= e(asset($js)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
