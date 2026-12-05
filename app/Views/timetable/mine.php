<div class="page-head">
  <div>
    <h1><?= e(__('tt.my')) ?></h1>
    <p><?= e(__('tt.sessions_count', ['n' => count($entries)])) ?></p>
  </div>
  <?php if ($entries): ?><a class="btn btn-outline-secondary" href="<?= e(url('/teacher/timetable', ['print' => 1])) ?>"><i class="bi bi-printer"></i> <?= e(__('imprimer')) ?></a><?php endif; ?>
</div>
<?php if (!$entries): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-calendar-week', 'title' => __('tt.none_yet'), 'text' => __('tt.none_yet_help')]) ?>
<?php else: ?>
  <?php if ($current): ?><div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2"><span><?= e(__('tt.current_session', ['n' => $current['num'], 'start' => $current['start'], 'end' => $current['end']])) ?></span>
    <a class="btn btn-sm btn-success" href="<?= e(url('/teacher/attendance')) ?>"><i class="bi bi-calendar2-check"></i> <?= e(__('absences_de_la_seance')) ?></a></div><?php endif; ?>
  <section class="panel p-0"><div class="tt-scroll">
    <?php App\Core\View::partial('tt_grid', ['entries' => $entries, 'days' => $days, 'periods' => $periods, 'by' => 'teacher', 'current' => $current]); ?>
  </div></section>
<?php endif; ?>
