<?php
$other = locale() === 'ar' ? 'fr' : 'ar';
$cls = $cls ?? 'btn-icon lang-btn';
?>
<form method="post" action="<?= e(url('/lang')) ?>" class="lang-switch">
  <?= csrf_field() ?>
  <input type="hidden" name="locale" value="<?= e($other) ?>">
  <button type="submit" class="<?= e($cls) ?>" lang="<?= e($other) ?>" aria-label="<?= e(App\Core\Lang::LOCALES[$other]) ?>" title="<?= e(App\Core\Lang::LOCALES[$other]) ?>"><?= $other === 'fr' ? 'FR' : 'ع' /* i18n-data: اسم اللغة بحرفها */ ?></button>
</form>
