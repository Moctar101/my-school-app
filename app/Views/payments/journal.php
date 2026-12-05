<?php use App\Models\Fee;
$q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'class_id' => $f['class_id'] ?: null, 'q' => $f['q'], 'fee_type' => $f['fee_type'], 'method' => $f['method']]); ?>
<div class="page-head">
  <div>
    <h1><?= e(__('historique_des_paiements')) ?></h1>
    <p><?= num($pg->total) ?> <?= e(__('paiement_s_total')) ?> <strong><?= money($total) ?></strong>
      <?php foreach ($byMethod as $bm): ?><span class="ms-2 small text-body-secondary">· <?= e(Fee::methodLabel($bm['method'])) ?>: <?= money($bm['total'], false) ?></span><?php endforeach; ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/journal', $q + ['export' => 1])) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
    <a class="btn btn-primary" href="<?= e(url('/payments/create')) ?>"><i class="bi bi-plus-circle"></i> <?= e(__('enregistrer_un_paiement')) ?></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/payments/journal')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="<?= e(__('nom_matricule_de_l_eleve_ou')) ?>" aria-label="<?= e(__('rechercher')) ?>"></div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <option value=""><?= e(__('toutes_les_classes')) ?></option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="fee_type" class="form-select" data-autosubmit aria-label="<?= e(__('type_de_frais')) ?>">
    <option value=""><?= e(__('tous_les_types')) ?></option>
    <?php foreach (Fee::types() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['fee_type']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="method" class="form-select" data-autosubmit aria-label="<?= e(__('mode_de_paiement')) ?>">
    <option value=""><?= e(__('tous_les_modes')) ?></option>
    <?php foreach (Fee::methods() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['method']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-receipt', 'title' => __('aucun_paiement_sur_cette_periode')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('recu_2')) ?></th><th><?= e(__('date')) ?></th><th><?= e(__('eleve')) ?></th><th><?= e(__('libelle')) ?></th><th class="num"><?= e(__('montant')) ?></th><th><?= e(__('mode')) ?></th><th><?= e(__('saisi_par')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="<?= e(__('recu_2')) ?>" class="num">R-<?= str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT) ?></td>
        <td data-label="<?= e(__('date')) ?>" class="num"><?= e($r['paid_at']) ?></td>
        <td data-label="<?= e(__('eleve')) ?>"><a href="<?= e(url('/students/' . $r['student_id'])) ?>"><?= e($r['full_name']) ?></a><small class="d-block text-body-secondary"><?= e($r['class_name']) ?></small></td>
        <td data-label="<?= e(__('libelle')) ?>"><?= e(Fee::lineLabel($r)) ?></td>
        <td data-label="<?= e(__('montant')) ?>" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
        <td data-label="<?= e(__('mode')) ?>"><?= e(Fee::methodLabel($r['method'])) ?><?php if ($r['reference']): ?><small class="d-block num text-body-secondary" dir="ltr"><?= e($r['reference']) ?></small><?php endif; ?></td>
        <td data-label="<?= e(__('saisi_par')) ?>"><?= e($r['created_by_name'] ?? '—') ?></td>
        <td class="text-end actions">
          <a class="btn btn-sm btn-light" href="<?= e(url('/payments/receipt', ['ids' => $r['id']])) ?>" target="_blank" rel="noopener" title="<?= e(__('recu_2')) ?>"><i class="bi bi-printer"></i></a>
          <a class="btn btn-sm btn-light" href="<?= e(url('/payments/' . $r['id'] . '/edit')) ?>" title="<?= e(__('modifier')) ?>"><i class="bi bi-pencil"></i></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
