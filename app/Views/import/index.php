<?php
/**
 * @var string $kind students|employees
 * @var ?array $job
 */
$isStudents = $kind === 'students';
$noun = $isStudents ? __('eleve_s') : __('employe_s');
$st = $job['state'] ?? null;
$statusLabel = ['error' => __('erreur'), 'dup' => __('doublon'), 'unmapped' => __('classe_inconnue'), 'skipped_class' => __('classe_ignoree')];
$statusChip = ['error' => 'chip-bad', 'dup' => 'chip-warn', 'unmapped' => 'chip-warn', 'skipped_class' => 'chip-muted'];
?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url($back)) ?>"><i class="bi bi-arrow-right"></i> <?= $isStudents ? __('eleves') : __('personnel') ?></a>
    <h1><?= e($pageTitle) ?></h1>
    <p><?= e(__('depuis_un_fichier_excel_ou_csv')) ?></p>
  </div>
</div>

<?php if (!$job): ?>
<div class="grid-2 align-start">
  <section class="panel">
    <header class="panel-head"><h2>1. <?= e(__('telechargez_le_modele_et_remplissez_le')) ?></h2></header>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <?php if ($xlsx): ?>
        <a class="btn btn-primary" href="<?= e(url($base . '/template', ['format' => 'xlsx'])) ?>"><i class="bi bi-file-earmark-excel"></i> <?= e(__('modele_excel')) ?></a>
      <?php endif; ?>
      <a class="btn btn-outline-secondary" href="<?= e(url($base . '/template', ['format' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> <?= e(__('modele_csv')) ?></a>
    </div>
    <p class="small text-body-secondary mb-2"><?= e(__('colonnes_celles_marquees_sont_obligatoir')) ?></p>
    <ul class="list-plain small mb-0">
      <?php foreach ($columns as [$label, , $required, $example]): ?>
        <li><b><?= e($label) ?></b><?= $required ? ' <span class="req">*</span>' : '' ?><?= $example !== '' && !str_starts_with($example, __('exemple')) ? ' — ' . e(__('lbl.example_colon')) . ' <span class="num">' . e($example) . '</span>' : '' ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($isStudents): ?>
      <p class="small mt-2 mb-0"><?= e(__('sexe_masculin_feminin_date_2015_03')) ?></p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <header class="panel-head"><h2>2. <?= e(__('televersez_le_fichier')) ?></h2></header>
    <form method="post" action="<?= e(url($base)) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="file" class="form-control mb-2" name="file" required accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" aria-label="<?= e(__('fichier')) ?>">
      <p class="form-text">xlsx<?= $xlsx ? '' : __('non_pris_en_charge_sur_ce') ?> <?= e(__('ou_csv_jusqu_a_3_mo')) ?></p>
      <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> <?= e(__('televerser_et_previsualiser')) ?></button>
    </form>
    <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-shield-check"></i> <?= e(__('rien_n_est_enregistre_avant_que')) ?></p>
  </section>
</div>

<?php else: ?>

<section class="panel">
  <header class="panel-head">
    <h2><?= e(__('fichier_2')) ?> <span class="ltr"><?= e($job['file']) ?></span></h2>
    <?php if (!$st['started']): ?><a class="btn btn-sm btn-light" href="<?= e(url($base)) ?>"><i class="bi bi-arrow-repeat"></i> <?= e(__('televerser_un_autre_fichier')) ?></a><?php endif; ?>
  </header>
  <p class="small text-body-secondary">
    <?= $job['format'] === 'xlsx' ? __('fichier_excel') : e(__('lbl.csv_encoding')) . ' <span class="ltr">' . e($job['encoding']) . '</span>' . ($job['encoding'] !== 'UTF-8' ? __('converti_en_utf_8') : '') ?>
    · <?= num($summary['total']) ?> <?= e(__('ligne_s')) ?></p>
  <div class="kpis">
    <div class="kpi"><span class="kpi-label"><?= e(__('pret_s_a_importer')) ?></span><span class="kpi-value text-success"><?= num($summary['ready']) ?></span></div>
    <div class="kpi"><span class="kpi-label"><?= e(__('erreurs')) ?></span><span class="kpi-value<?= $summary['error'] ? ' text-danger' : '' ?>"><?= num($summary['error']) ?></span></div>
    <div class="kpi"><span class="kpi-label"><?= e(__('doublons_ignores')) ?></span><span class="kpi-value"><?= num($summary['dup']) ?></span></div>
    <?php if ($isStudents): ?><div class="kpi"><span class="kpi-label"><?= e(__('avec_une_classe_inconnue')) ?></span><span class="kpi-value<?= $summary['unmapped'] ? ' text-warning' : '' ?>"><?= num($summary['unmapped']) ?></span></div><?php endif; ?>
  </div>
</section>

<?php if ($st['finished']): ?>
  <section class="panel">
    <header class="panel-head"><h2><i class="bi bi-check-circle text-success"></i> <?= e(__('importation_terminee')) ?></h2></header>
    <p><?= e(__('ajoute_s')) ?> <b><?= num($st['inserted']) ?></b> <?= $noun ?><?= e(__('ignore_s')) ?> <b><?= num($st['skipped']) ?></b> <?= e(__('ligne_s_erreurs_ou_doublons')) ?></p>
    <?php if ($st['failed']): ?>
      <p class="mb-1"><?= e(__('lignes_non_inserees')) ?></p>
      <ul class="small"><?php foreach ($st['failed'] as $f): ?><li><?= e(__('ligne')) ?> <?= (int) $f['line'] ?> — <?= e($f['name']) ?>: <?= e($f['why']) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url($back)) ?>"><?= $isStudents ? __('voir_les_eleves') : __('voir_le_personnel') ?></a>
    <a class="btn btn-light" href="<?= e(url($base)) ?>"><?= e(__('importer_un_autre_fichier')) ?></a>
  </section>
<?php else: ?>

  <?php if ($isStudents && $job['classes'] && !$st['started']): ?>
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('classes_du_fichier')) ?></h2></header>
    <?php if (!$classes): ?>
      <div class="alert alert-warning"><?= e(__('aucune_classe_dans_l_annee_en')) ?> <a href="<?= e(url('/classes')) ?>"><?= e(__('creez_les_classes')) ?></a> <?= e(__('puis_televersez_a_nouveau_le_fichier')) ?></div>
    <?php else: ?>
    <form method="post" action="<?= e(url($base . '/map')) ?>">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($job['token']) ?>">
      <div class="map-grid">
        <?php $i = 0; foreach ($job['classes'] as $name => $cid): ?>
          <label class="form-label" for="map<?= $i ?>"><?= e($name) ?> <?= $cid === null ? '<span class="chip chip-warn">' . e(__('inconnu')) . '</span>' : '' ?></label>
          <select class="form-select" id="map<?= $i ?>" name="map[<?= $i ?>]">
            <?php if ($cid === null): ?><option value="">— <?= e(__('choisir_la_classe')) ?></option><?php endif; ?>
            <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $cid) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            <option value="skip"<?= $cid === 0 ? ' selected' : '' ?>><?= e(__('ignorer_les_lignes_de_cette_classe')) ?></option>
          </select>
        <?php $i++; endforeach; ?>
      </div>
      <button class="btn btn-outline-primary mt-3" type="submit"><i class="bi bi-link-45deg"></i> <?= e(__('enregistrer_l_association')) ?></button>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php
  $problems = array_values(array_filter($job['records'], static fn($r) => App\Models\Importer::status($job, $r) !== 'ready'));
  $sample = array_slice(array_values(array_filter($job['records'], static fn($r) => App\Models\Importer::status($job, $r) === 'ready')), 0, 8);
  ?>
  <?php if ($problems): ?>
  <section class="panel p-0">
    <header class="panel-head px-3 pt-3"><h2><?= e(__('lignes_qui_ne_seront_pas_importees')) ?><?= count($problems) ?>)</h2></header>
    <table class="table table-sm align-middle mb-0 table-cards">
      <thead><tr><th><?= e(__('ligne')) ?></th><th><?= e(__('nom')) ?></th><th><?= e(__('statut')) ?></th><th><?= e(__('motif')) ?></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($problems, 0, 300) as $r): $s = App\Models\Importer::status($job, $r); ?>
        <tr>
          <td data-label="<?= e(__('ligne')) ?>" class="num"><?= (int) $r['line'] ?></td>
          <td data-label="<?= e(__('nom')) ?>"><?= e($r['raw']['full_name'] ?? '') ?></td>
          <td data-label="<?= e(__('statut')) ?>"><span class="chip <?= e($statusChip[$s]) ?>"><?= e($statusLabel[$s]) ?></span></td>
          <td data-label="<?= e(__('motif')) ?>" class="small"><?= e($s === 'error' ? implode(' · ', $r['err']) : ($s === 'dup' ? $r['dup'] : __('classe_3') . ($r['d']['class'] ?? ''))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (count($problems) > 300): ?><p class="small p-3 mb-0">… <?= e(__('et_2')) ?><?= count($problems) - 300 ?> <?= e(__('autre_s_ligne_s')) ?></p><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($sample && !$st['started']): ?>
  <section class="panel p-0">
    <header class="panel-head px-3 pt-3"><h2><?= e(__('echantillon_des_lignes_pretes')) ?></h2></header>
    <table class="table table-sm mb-0 table-cards">
      <thead><tr><th><?= e(__('ligne')) ?></th><th><?= e(__('nom')) ?></th><?php if ($isStudents): ?><th><?= e(__('sexe')) ?></th><th><?= e(__('naissance')) ?></th><th><?= e(__('classe')) ?></th><th><?= e(__('parent_tuteur')) ?></th><?php else: ?><th><?= e(__('fonction')) ?></th><th><?= e(__('telephone')) ?></th><th><?= e(__('salaire')) ?></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($sample as $r): $d = $r['d']; ?>
        <tr>
          <td data-label="<?= e(__('ligne')) ?>" class="num"><?= (int) $r['line'] ?></td>
          <td data-label="<?= e(__('nom')) ?>"><?= e($d['full_name']) ?></td>
          <?php if ($isStudents): ?>
            <td data-label="<?= e(__('sexe')) ?>"><?= e(gender_label($d['gender'])) ?></td>
            <td data-label="<?= e(__('naissance')) ?>" class="num"><?= e($d['birth_date'] ?? '—') ?></td>
            <td data-label="<?= e(__('classe')) ?>"><?php foreach ($classes as $c) { if ((int) $c['id'] === (int) ($job['classes'][$d['class']] ?? -1)) { echo e($c['name']); } } ?></td>
            <td data-label="<?= e(__('parent_tuteur')) ?>"><?= e($d['guardian_name'] ?: '—') ?> <span class="num"><?= e($d['guardian_phone'] ?? '') ?></span></td>
          <?php else: ?>
            <td data-label="<?= e(__('fonction')) ?>"><?= e(employee_role_label($d['role'])) ?></td>
            <td data-label="<?= e(__('telephone')) ?>" class="num"><?= e($d['phone'] ?? '—') ?></td>
            <td data-label="<?= e(__('salaire')) ?>" class="num"><?= money($d['salary_amount']) ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endif; ?>

  <section class="panel sticky-bar">
    <form method="post" action="<?= e(url($base . '/run')) ?>" data-import-run>
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($job['token']) ?>">
      <progress class="w-100 mb-2" max="<?= (int) $summary['total'] ?>" value="<?= (int) $st['done'] ?>"<?= $st['started'] ? '' : ' hidden' ?>></progress>
      <p class="small mb-2" data-import-status><?= $st['started'] ? __('traite') . num($st['done']) . __('sur') . num($summary['total']) . __('ajoute_s_2') . num($st['inserted']) . '.' : '' ?></p>
      <?php if ($summary['unmapped'] > 0 && !$st['started']): ?>
        <p class="text-warning small mb-2"><?= e(__('associez_les_classes_inconnues_ci_dessus')) ?></p>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit"<?= ($summary['ready'] === 0 || ($summary['unmapped'] > 0 && !$st['started'])) ? ' disabled' : '' ?>>
        <i class="bi bi-database-add"></i> <?= $st['started'] ? __('poursuivre_l_importation') : __('importer_2') . num($summary['ready']) . ' ' . $noun ?>
      </button>
      <span class="small text-body-secondary ms-2"><?= e(__('par_lots_de')) ?> <?= App\Models\Importer::BATCH ?> <?= e(__('ligne_s_2')) ?></span>
    </form>
  </section>
<?php endif; ?>
<?php endif; ?>
