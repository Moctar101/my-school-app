<?php
/** شريطا الفصل ولغة الكشف (خارج إطار الكشف، لا يُطبعان)
 * @var App\Core\DocLang $D */
use App\Models\Result;
?>
<?php if (empty($bulk)): ?>
<div class="no-print term-switch">
  <?php foreach (Result::terms() as $t => $tl): ?>
    <a class="pbtn<?= $t === $term ? ' primary' : '' ?>" href="<?= e(url('/results/transcript/' . $student['id'], ['term' => $t, 'year_id' => $class['school_year_id'], 'lang' => $langOverride ?: null])) ?>"><?= e(__('trimestre_2')) ?> <?= e($tl) ?></a>
  <?php endforeach; ?>
</div>
<div class="no-print doc-lang-switch">
  <span class="pbtn-note"><?= e(__('doclang.switch')) ?>:</span>
  <?php foreach (App\Core\DocLang::MODES as $m => $k): ?>
    <a class="pbtn<?= $m === $D->mode ? ' primary' : '' ?>" href="<?= e(url('/results/transcript/' . $student['id'], ['term' => $term, 'year_id' => $class['school_year_id'], 'lang' => $m])) ?>"><?= e(__($k)) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
