<?php
use App\Core\Session;

$flashes = Session::takeFlash();
Session::forget('_old');
$linkSchool = !sid() && !empty($school['id']) ? $school : null; // صفحة دخول مدرسة معيّنة (/s/code أو الرمز المحفوظ)
$schoolName = sid() ? setting('school_name', 'المدرسة')
    : ($linkSchool ? (string) App\Core\Settings::get('school_name', $linkSchool['name'], $linkSchool['id']) : App\Core\Settings::platform('platform_name', 'منصة تسيير المدارس'));
$logoUrl = url('/logo') . ($linkSchool ? '?s=' . rawurlencode($linkSchool['code']) : '');
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f5e4f">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($pageTitle ?? 'تسجيل الدخول') . ' — ' . $schoolName) ?></title>
<link rel="icon" href="<?= e($logoUrl) ?>">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.rtl.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-wrap">
  <section class="auth-panel">
    <div class="auth-brand">
      <img src="<?= e($logoUrl) ?>" alt="شعار <?= e($schoolName) ?>" width="88" height="88">
      <h1><?= e($schoolName) ?></h1>
      <?php if (sid() && ($slogan = setting('school_slogan'))): ?><p><?= e($slogan) ?></p><?php elseif ($linkSchool): ?><p>دخول موظفي المدرسة</p><?php elseif (!sid()): ?><p>التلاميذ، الغياب، النتائج، والرسوم في مكان واحد</p><?php endif; ?>
    </div>
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> py-2 small" role="alert"><?= nl2br(e($f['message'])) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </section>
  <p class="auth-foot">اتصال مشفّر · بيانات كل مدرسة منفصلة ومحمية</p>
</main>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
