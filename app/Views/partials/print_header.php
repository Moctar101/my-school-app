<header class="doc-head">
  <img src="<?= e(url('/logo')) ?>" alt="" class="doc-logo">
  <div class="doc-school">
    <strong><?= e(setting('school_name', '')) ?></strong>
    <?php if (setting('school_name_fr')): ?><span dir="ltr"><?= e(setting('school_name_fr')) ?></span><?php endif; ?>
    <?php if (setting('school_phone') || setting('school_address')): ?>
      <small><?= e(trim(setting('school_address', '') . ' · ' . setting('school_phone', ''), ' ·')) ?></small>
    <?php endif; ?>
  </div>
  <div class="doc-title">
    <h1><?= e($docTitle ?? '') ?></h1>
    <?php if (!empty($docSub)): ?><p><?= e($docSub) ?></p><?php endif; ?>
  </div>
</header>
