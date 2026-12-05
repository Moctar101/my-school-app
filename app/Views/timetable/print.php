<?php /** طباعة A4: جدول قسم أو أستاذ في كل صفحة */ ?>
<?php foreach ($sheets as $i => $sh): ?>
<div class="sheet landscape tt-sheet<?= $i < count($sheets) - 1 ? ' page-break' : '' ?>">
  <?php App\Core\View::partial('print_header', ['docTitle' => $sh['title'], 'docSub' => App\Models\SchoolYear::current()['name'] ?? '']); ?>
  <?php App\Core\View::partial('tt_grid', ['entries' => $sh['entries'], 'days' => $days, 'periods' => $periods, 'by' => $sh['by']]); ?>
  <p class="tt-foot"><?= e(__('tt.sessions_count', ['n' => count($sh['entries'])])) ?></p>
</div>
<?php endforeach; ?>
