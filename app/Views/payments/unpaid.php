<?php $q = ['period' => $period, 'class_id' => $classId ?: null, 'mode' => $mode === 'all' ? 'all' : null]; ?>
<div class="page-head">
  <div>
    <h1><?= e(__('retards_de_paiement')) ?></h1>
    <p><?= count($rows) ?> <?= e(__('eleve_s')) ?> <?= $mode === 'all' ? __('ont_des_arrieres') : __('n_ont_pas_regle_les_frais') ?><?= e($label) ?>
      <?php if ($totalRemaining > 0): ?> · <?= e(__('reste_a_payer')) ?> <strong><?= money($totalRemaining) ?></strong><?php endif; ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> <?= e(__('imprimer')) ?></span></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/unpaid', $q + ['export' => 1])) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments/unpaid')) ?>">
  <select name="mode" class="form-select" data-autosubmit aria-label="<?= e(__('affichage')) ?>">
    <option value=""><?= e(__('mois_precis')) ?></option>
    <option value="all"<?= selected('all', $mode) ?>><?= e(__('tous_les_arrieres_jusqu_au_mois')) ?></option>
  </select>
  <select name="period" class="form-select" data-autosubmit aria-label="<?= e(__('mois_2')) ?>">
    <?php foreach ($months as $m): ?><option value="<?= e($m['period']) ?>"<?= selected($m['period'], $period) ?>><?= e($m['label']) ?></option><?php endforeach; ?>
  </select>
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <option value=""><?= e(__('toutes_les_classes')) ?></option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $classId) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-check2-circle', 'title' => __('aucun_arriere') . $label]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('eleve')) ?></th><th><?= e(__('classe')) ?></th><th><?= e(__('mois')) ?></th><th class="num"><?= e(__('reste_a_payer')) ?></th><th><?= e(__('parent_tuteur')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="<?= e(__('eleve')) ?>"><a href="<?= e(url('/students/' . $r['id'] . '/statement')) ?>" target="_blank" rel="noopener"><?= e($r['full_name']) ?></a><small class="d-block num text-body-secondary"><?= e($r['school_number']) ?></small></td>
        <td data-label="<?= e(__('classe')) ?>"><?= e($r['class_name']) ?></td>
        <td data-label="<?= e(__('mois')) ?>"><?= e($r['months_label']) ?><?php if (($r['status'] ?? '') === 'partial'): ?> <span class="badge text-bg-warning"><?= e(__('partiel')) ?></span><?php endif; ?></td>
        <td data-label="<?= e(__('reste_a_payer')) ?>" class="num fw-semibold"><?= $r['remaining'] !== null ? money($r['remaining'], false) : '—' ?></td>
        <td data-label="<?= e(__('parent_tuteur')) ?>"><?= e($r['wa_name'] ?: '—') ?>
          <?php if ($r['wa_phone']): ?><a class="d-block num" href="tel:<?= e($r['wa_phone']) ?>"><i class="bi bi-telephone"></i> <?= e($r['wa_phone']) ?></a><?php endif; ?></td>
        <td class="text-end actions">
          <?php if ($r['wa']): ?><a class="btn btn-sm btn-whatsapp" href="<?= e($r['wa']) ?>" target="_blank" rel="noopener" title="<?= e(__('rappel_au_parent_par_whatsapp')) ?>"><i class="bi bi-whatsapp"></i><span class="d-md-none"> <?= e(__('rappel')) ?></span></a><?php endif; ?>
          <a class="btn btn-sm btn-primary" href="<?= e(url('/payments/create', ['student_id' => $r['id'], 'period' => $r['months'][0]])) ?>"><i class="bi bi-plus-circle"></i> <?= e(__('enregistrer_le_paiement')) ?></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
