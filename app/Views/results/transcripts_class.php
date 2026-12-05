<?php use App\Models\Result; ?>
<div class="no-print term-switch">
  <?php foreach (Result::terms() as $t => $tl): ?>
    <a class="pbtn<?= $t === $term ? ' primary' : '' ?>" href="<?= e(url('/results/transcripts', ['class_id' => $class['id'], 'term' => $t])) ?>"><?= e(__('trimestre_2')) ?> <?= e($tl) ?></a>
  <?php endforeach; ?>
  <span class="pbtn-note"><?= count($pages) ?> <?= e(__('bulletin')) ?> <?= e($class['name']) ?></span>
</div>
<?php if (!$pages): ?>
  <div class="sheet"><p><?= e(__('aucun_eleve_dans_cette_classe_2')) ?></p></div>
<?php endif; ?>
<?php foreach ($pages as $i => $html): ?>
  <div class="bulk-page<?= $i < count($pages) - 1 ? ' page-break' : '' ?>"><?= $html ?></div>
<?php endforeach; ?>
