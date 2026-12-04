<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>خطأ في الخادم</title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"></head>
<body class="auth-body">
<main class="auth-wrap"><section class="auth-panel text-center">
  <div class="error-code">500</div>
  <h1 class="h5">حدث خطأ غير متوقع</h1>
  <p>سُجّل الخطأ تلقائياً. إن تكرر أبلغ المدير برقم المرجع: <strong dir="ltr"><?= e($reference ?? '') ?></strong></p>
  <a href="<?= e(url('/')) ?>">العودة إلى الرئيسية</a>
</section></main>
</body></html>
