<div class="page-head">
  <div><h1><?= e(__('erreurs_et_journaux')) ?></h1><p><?= e(__('chaque_erreur_est_affichee_a_l')) ?></p></div>
  <div class="page-actions">
    <form method="post" action="<?= e(url('/platform/logs/clear')) ?>" data-confirm="<?= e(__('effacer_tous_les_fichiers_journaux')) ?>"><?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i> <?= e(__('effacer_le_journal')) ?></button></form>
  </div>
</div>
<div class="year-tabs">
  <a class="year-tab<?= $kind === 'errors' ? ' active' : '' ?>" href="<?= e(url('/platform/logs')) ?>"><?= e(__('erreurs_seulement')) ?></a>
  <a class="year-tab<?= $kind === 'all' ? ' active' : '' ?>" href="<?= e(url('/platform/logs', ['kind' => 'all'])) ?>"><?= e(__('tout_le_journal')) ?></a>
</div>
<?php if ($files): ?><p class="small text-body-secondary"><?php foreach ($files as $f): ?><span class="chip num"><?= e($f['name']) ?> · <?= num($f['size'] / 1024, 1) ?> KB</span> <?php endforeach; ?></p><?php endif; ?>
<?php if (!$entries): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-check2-circle', 'title' => __('aucune_erreur_enregistree')]) ?>
<?php else: ?>
<div class="panel">
  <?php foreach ($entries as $en): ?>
    <div class="log-entry">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="num small"><?= e($en['time']) ?></span>
        <?php if ($en['ref']): ?><span class="chip chip-bad num">#<?= e($en['ref']) ?></span><?php endif; ?>
      </div>
      <div class="small mt-1 ltr-block" dir="ltr"><?= e(mb_substr($en['message'], 0, 600)) ?></div>
      <?php if ($en['trace']): ?><details><summary class="small"><?= e(__('details_2')) ?></summary><pre><?= e(implode("\n", $en['trace'])) ?></pre></details><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
