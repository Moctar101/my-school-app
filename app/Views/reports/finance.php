<?php
$chart = ['labels' => [], 'series' => [['name' => __('recettes'), 'values' => []], ['name' => __('depenses_et_salaires'), 'values' => []]]];
foreach ($months as $k => $m) {
    $chart['labels'][] = month_name((int) substr($k, 5, 2));
    $chart['series'][0]['values'][] = round($m['income'] ?? 0);
    $chart['series'][1]['values'][] = round(($m['expenses'] ?? 0) + ($m['salaries'] ?? 0));
}
?>
<div class="page-head">
  <div><h1><?= e(__('rapport_financier')) ?></h1><p><?= e(__('du')) ?> <?= e(date_ar($from)) ?> <?= e(__('au')) ?> <?= e(date_ar($to)) ?></p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/reports/finance', ['from' => $from, 'to' => $to, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> <?= e(__('imprimer')) ?></a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/reports/finance')) ?>">
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>

<div class="kpis">
  <div class="kpi kpi-good"><span class="kpi-label"><?= e(__('recettes_frais')) ?></span><span class="kpi-value"><?= money($income, false) ?></span></div>
  <div class="kpi"><span class="kpi-label"><?= e(__('depenses')) ?></span><span class="kpi-value"><?= money($expenses, false) ?></span></div>
  <div class="kpi"><span class="kpi-label"><?= e(__('salaires')) ?></span><span class="kpi-value"><?= money($salaries, false) ?></span></div>
  <div class="kpi <?= $net < 0 ? 'kpi-alert' : 'kpi-good' ?>"><span class="kpi-label"><?= e(__('solde')) ?></span><span class="kpi-value"><?= money($net, false) ?></span><span class="kpi-foot"><?= e(__('mru_2')) ?></span></div>
</div>

<div class="grid-2">
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('par_mois_2')) ?></h2></header>
    <?php if ($months): ?><div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="<?= e(__('graphique_mensuel')) ?>"></div><?php endif; ?>
    <table class="table table-sm mb-0 mt-2">
      <thead><tr><th><?= e(__('mois_2')) ?></th><th class="num"><?= e(__('recettes')) ?></th><th class="num"><?= e(__('depenses')) ?></th><th class="num"><?= e(__('salaires')) ?></th><th class="num"><?= e(__('solde')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($months as $k => $m): $n = ($m['income'] ?? 0) - ($m['expenses'] ?? 0) - ($m['salaries'] ?? 0); ?>
        <tr><td><?= e(month_name((int) substr($k, 5, 2)) . ' ' . substr($k, 0, 4)) ?></td><td class="num"><?= money($m['income'] ?? 0, false) ?></td><td class="num"><?= money($m['expenses'] ?? 0, false) ?></td><td class="num"><?= money($m['salaries'] ?? 0, false) ?></td><td class="num fw-semibold <?= $n < 0 ? 'text-danger' : '' ?>"><?= money($n, false) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <div class="stack">
    <section class="panel">
      <header class="panel-head"><h2><?= e(__('frais_par_classe')) ?></h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byClass as $c): ?><tr><td><?= e($c['name']) ?></td><td class="num"><?= (int) $c['n'] ?> <?= e(__('paiement')) ?></td><td class="num fw-semibold"><?= money($c['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byClass): ?><tr><td class="text-body-secondary"><?= e(__('aucune_donnee_3')) ?></td></tr><?php endif; ?>
      </tbody></table>
    </section>
    <section class="panel">
      <header class="panel-head"><h2><?= e(__('recettes_par_type_et_mode_de')) ?></h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byType as $t): ?><tr><td><?= e(App\Models\Fee::typeLabel($t['k'])) ?></td><td class="num fw-semibold"><?= money($t['total'], false) ?></td></tr><?php endforeach; ?>
        <?php foreach ($byMethod as $t): ?><tr class="text-body-secondary"><td><i class="bi bi-wallet2"></i> <?= e(App\Models\Fee::methodLabel($t['k'])) ?></td><td class="num"><?= money($t['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byType): ?><tr><td class="text-body-secondary"><?= e(__('aucune_donnee_3')) ?></td></tr><?php endif; ?>
      </tbody></table>
    </section>
    <section class="panel">
      <header class="panel-head"><h2><?= e(__('depenses_par_categorie')) ?></h2></header>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($byCategory as $c): ?><tr><td><?= e($c['category'] ? expense_cat($c['category']) : __('sans_categorie')) ?></td><td class="num fw-semibold"><?= money($c['total'], false) ?></td></tr><?php endforeach; ?>
        <?php if (!$byCategory): ?><tr><td class="text-body-secondary"><?= e(__('aucune_donnee_3')) ?></td></tr><?php endif; ?>
      </tbody></table>
    </section>
  </div>
</div>
