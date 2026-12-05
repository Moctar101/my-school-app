<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('rapport_financier'), 'docSub' => __('du_3') . date_ar($from) . __('au_2') . date_ar($to)]) ?>
  <table class="kv wide">
    <tr><th><?= e(__('recettes_frais')) ?></th><td class="num"><?= money($income) ?></td></tr>
    <tr><th><?= e(__('depenses')) ?></th><td class="num"><?= money($expenses) ?></td></tr>
    <tr><th><?= e(__('salaires')) ?></th><td class="num"><?= money($salaries) ?></td></tr>
    <tr><th><?= e(__('solde')) ?></th><td class="num"><b><?= money($net) ?></b></td></tr>
  </table>
  <table class="doc-table">
    <thead><tr><th><?= e(__('mois_2')) ?></th><th><?= e(__('recettes')) ?></th><th><?= e(__('depenses')) ?></th><th><?= e(__('salaires')) ?></th><th><?= e(__('solde')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($months as $k => $m): ?>
      <tr><td><?= e(month_name((int) substr($k, 5, 2)) . ' ' . substr($k, 0, 4)) ?></td><td class="num"><?= money($m['income'] ?? 0, false) ?></td><td class="num"><?= money($m['expenses'] ?? 0, false) ?></td><td class="num"><?= money($m['salaries'] ?? 0, false) ?></td><td class="num"><?= money(($m['income'] ?? 0) - ($m['expenses'] ?? 0) - ($m['salaries'] ?? 0), false) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="signs"><div><?= e(__('le_comptable')) ?></div><div><?= e(__('le_directeur')) ?></div></div>
</div>
