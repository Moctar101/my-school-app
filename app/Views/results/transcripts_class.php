<?php use App\Models\Result; ?>
<div class="no-print term-switch">
  <?php foreach (Result::TERMS as $t => $tl): ?>
    <a class="pbtn<?= $t === $term ? ' primary' : '' ?>" href="<?= e(url('/results/transcripts', ['class_id' => $class['id'], 'term' => $t])) ?>">الفصل <?= e($tl) ?></a>
  <?php endforeach; ?>
  <span class="pbtn-note"><?= count($pages) ?> كشف · <?= e($class['name']) ?></span>
</div>
<?php if (!$pages): ?>
  <div class="sheet"><p>لا تلاميذ في هذا القسم.</p></div>
<?php endif; ?>
<?php foreach ($pages as $i => $html): ?>
  <div class="bulk-page<?= $i < count($pages) - 1 ? ' page-break' : '' ?>"><?= $html ?></div>
<?php endforeach; ?>
