<div class="page-head">
  <div><h1><?= e(__('abonnements')) ?></h1><p><?= count($rows) ?> <?= e(__('paiement_s_total')) ?> <strong><?= money($total) ?></strong></p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/platform/subscriptions', ['from' => $from, 'to' => $to, 'export' => 1])) ?>"><i class="bi bi-filetype-csv"></i> <?= e(__('exporter')) ?></a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/subscriptions')) ?>">
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-credit-card', 'title' => __('aucun_paiement_sur_cette_periode'), 'text' => __('les_paiements_d_abonnement_s_enregistren')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('date_de_paiement')) ?></th><th><?= e(__('etablissement')) ?></th><th><?= e(__('periode')) ?></th><th class="num"><?= e(__('montant')) ?></th><th><?= e(__('mode')) ?></th><th><?= e(__('saisi_par')) ?></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="<?= e(__('date_de_paiement')) ?>" class="num"><?= e($r['paid_at']) ?></td>
        <td data-label="<?= e(__('etablissement')) ?>"><a href="<?= e(url('/platform/schools/' . $r['school_id'])) ?>"><?= e($r['school_name']) ?></a></td>
        <td data-label="<?= e(__('periode')) ?>" class="num"><?= e($r['period_from']) ?> ← <?= e($r['period_to']) ?></td>
        <td data-label="<?= e(__('montant')) ?>" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
        <td data-label="<?= e(__('mode')) ?>"><?= e($r['method'] ?: '—') ?></td>
        <td data-label="<?= e(__('saisi_par')) ?>"><?= e($r['by_name'] ?? '—') ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php endif; ?>
