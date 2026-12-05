<?php /** التوزيع الآلي: يجري في المتصفح، ثم يُرسل الناتج للحفظ */ ?>
<div class="page-head">
  <div>
    <h1><?= e(__('tt.generate')) ?></h1>
    <p><?= e(__('tt.generate_help')) ?></p>
  </div>
</div>
<?php App\Core\View::partial('tt_tabs'); ?>
<?php if (!$payload['classes']): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe'), 'text' => __('tt.no_classes')]) ?>
<?php else: ?>
<section class="panel mb-3" data-tt-generator data-save="<?= e(url('/timetable/generate')) ?>">
  <ul class="small mb-3">
    <li><?= e(__('tt.gen_rule1')) ?></li>
    <li><?= e(__('tt.gen_rule2')) ?></li>
    <li><?= e(__('tt.gen_rule3')) ?></li>
  </ul>
  <div class="d-flex gap-2 flex-wrap align-items-center">
    <button type="button" class="btn btn-primary" data-tt-run><i class="bi bi-magic"></i> <?= e(__('tt.run')) ?></button>
    <button type="button" class="btn btn-success" data-tt-gsave hidden><i class="bi bi-check-lg"></i> <?= e(__('tt.save_generated')) ?></button>
    <span class="small" data-tt-gstatus role="status"></span>
  </div>
  <div data-tt-report class="mt-3"></div>
</section>
<div data-tt-preview class="tt-preview"></div>
<script type="application/json" id="tt-data"><?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
