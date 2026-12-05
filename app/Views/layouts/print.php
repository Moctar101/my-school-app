<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($pageTitle ?? 'طباعة') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('vendor/icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>">
</head>
<body<?= !empty($auto) ? ' data-autoprint="1"' : '' ?>>
<div class="print-toolbar no-print">
  <a href="<?= e($backUrl ?? '#') ?>" class="pbtn" data-action="back"><i class="bi bi-arrow-right"></i> رجوع</a>
  <?php if (!empty($waLink)): ?>
    <a href="<?= e($waLink) ?>" class="pbtn wa" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> إرسال لولي الأمر عبر واتساب</a>
  <?php endif; ?>
  <button type="button" class="pbtn primary" data-action="print"><i class="bi bi-printer"></i> طباعة</button>
</div>
<?= $content ?>
<script src="<?= e(asset('js/print.js')) ?>"></script>
</body>
</html>
