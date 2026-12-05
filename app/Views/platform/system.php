<div class="page-head">
  <div>
    <h1><?= e(__('diagnostic_du_serveur')) ?></h1>
    <p><?= e(__('ce_qui_est_disponible_sur_l')) ?></p>
  </div>
</div>

<section class="panel p-0 mb-3">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('extension')) ?></th><th><?= e(__('statut')) ?></th><th><?= e(__('fonctions_concernees')) ?></th><th><?= e(__('solution_de_repli')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($ext as $x): ?>
      <tr>
        <td data-label="<?= e(__('extension')) ?>"><b class="ltr num"><?= e($x['name']) ?></b><?= $x['required'] ? ' <span class="chip">' . e(__('lbl.required')) . '</span>' : '' ?></td>
        <td data-label="<?= e(__('statut')) ?>"><?php if ($x['ok']): ?><span class="chip chip-good"><i class="bi bi-check-lg"></i> <?= e(__('disponible')) ?></span>
          <?php else: ?><span class="chip <?= $x['required'] ? 'chip-bad' : 'chip-muted' ?>"><i class="bi bi-x-lg"></i> <?= e(__('indisponible')) ?></span><?php endif; ?></td>
        <td data-label="<?= e(__('fonctions_concernees')) ?>"><?= e($x['feature']) ?></td>
        <td data-label="<?= e(__('repli')) ?>"><?= $x['ok'] ? '<span class="text-muted">—</span>' : e($x['fallback'] ?? __('aucun_repli_l_application_ne_fonctionne')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<div class="row g-3">
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6">PHP <?= e(__('et_base_de_donnees')) ?></h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <li><span>PHP</span><b class="ltr num"><?= e($php) ?> (<?= e($sapi) ?>)</b></li>
        <li><span><?= e(__('base_de_donnees')) ?></span><b class="ltr num"><?= e($db) ?></b></li>
        <li><span><?= e(__('version_du_schema_code_base')) ?></span><b class="num"><?= (int) $schema['code'] ?> / <?= $schema['db'] === null ? '—' : (int) $schema['db'] ?></b></li>
        <li><span><?= e(__('fuseau_horaire')) ?></span><b class="ltr num"><?= e($tz) ?></b></li>
        <?php foreach ($ini as $k => $v): ?><li><span class="ltr"><?= e($k) ?></span><b class="ltr num"><?= e((string) $v) ?></b></li><?php endforeach; ?>
      </ul>
    </section>
  </div>
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6"><?= e(__('dossiers')) ?></h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <?php foreach ($dirs as $d => $st): ?>
          <li><span class="ltr"><?= e($d) ?></span><?= $st === 'ok' ? '<span class="chip chip-good">' . e(__('lbl.writable')) . '</span>' : ($st === 'readonly' ? '<span class="chip chip-bad">' . e(__('lbl.readonly')) . '</span>' : '<span class="chip chip-muted">' . e(__('lbl.missing_dir')) . '</span>') ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
