<?php
/** محرر جدول الحصص لقسم: سحب وإفلات على الحاسوب، ولمس للاختيار ثم لمس للوضع على الهاتف */
$missing = $class ? App\Controllers\TimetableController::missingTeachers($class) : 0;
?>
<div class="page-head">
  <div>
    <h1><?= e(__('tt.title')) ?></h1>
    <p><?= e(__('tt.edit_help')) ?></p>
  </div>
  <?php if ($class): ?>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?= e(url('/timetable/print', ['class_id' => $class['id']])) ?>"><i class="bi bi-printer"></i> <?= e(__('tt.print_class')) ?></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/timetable/print', ['all' => 'classes'])) ?>"><i class="bi bi-files"></i> <?= e(__('tt.print_all_classes')) ?></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/timetable/print', ['all' => 'teachers'])) ?>"><i class="bi bi-people"></i> <?= e(__('tt.print_all_teachers')) ?></a>
  </div>
  <?php endif; ?>
</div>
<?php App\Core\View::partial('tt_tabs'); ?>

<?php if (!$classes): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe'), 'text' => __('tt.no_classes')]) ?>
<?php else: ?>
<form class="filters" method="get" action="<?= e(url('/timetable')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if ($missing): ?><div class="alert alert-warning"><?= e(__('tt.missing_teachers', ['n' => $missing])) ?> <a href="<?= e(url('/teachers', ['class_id' => $class['id']])) ?>"><?= e(__('enseignants_et_affectations')) ?></a></div><?php endif; ?>

<div class="tt-editor" data-tt-editor data-class="<?= (int) $class['id'] ?>" data-save="<?= e(url('/timetable/save')) ?>">
  <section class="panel tt-palette-wrap">
    <h2 class="h6 mb-2"><?= e(__('tt.to_place')) ?> <small class="text-body-secondary" data-tt-remaining></small></h2>
    <div class="tt-palette" data-tt-palette aria-label="<?= e(__('tt.to_place')) ?>"></div>
    <p class="small text-body-secondary mb-0 mt-2"><?= e(__('tt.palette_help')) ?></p>
  </section>
  <section class="panel p-0 tt-board">
    <div class="tt-scroll"><table class="tt-grid tt-edit" data-tt-grid></table></div>
  </section>
  <div class="tt-actions">
    <div class="tt-selbar" data-tt-selbar hidden>
      <span data-tt-selname></span>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-tt-pin><i class="bi bi-pin-angle"></i> <span><?= e(__('tt.pin')) ?></span></button>
      <button type="button" class="btn btn-sm btn-outline-danger" data-tt-remove><i class="bi bi-x-lg"></i> <?= e(__('tt.remove')) ?></button>
      <button type="button" class="btn btn-sm btn-link" data-tt-cancel><?= e(__('annuler')) ?></button>
    </div>
    <ul class="tt-conflicts" data-tt-conflicts></ul>
    <div class="d-flex gap-2 align-items-center flex-wrap">
      <button type="button" class="btn btn-primary" data-tt-save><i class="bi bi-check-lg"></i> <?= e(__('tt.save')) ?></button>
      <span class="small" data-tt-status role="status"></span>
    </div>
  </div>
</div>
<script type="application/json" id="tt-data"><?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
