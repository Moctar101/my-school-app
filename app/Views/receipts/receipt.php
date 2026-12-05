<?php
$titles = ['fees' => __('recu_de_paiement_des_frais'), 'salary' => __('recu_de_paiement_de_salaire'), 'expense' => __('bon_de_decaissement')];
$total = array_sum(array_column($lines, 'amount'));
?>
<div class="receipt">
  <?php App\Core\View::partial('print_header', ['docTitle' => $titles[$type] ?? __('recu'), 'docSub' => __('n_2') . $number]) ?>
  <table class="kv">
    <?php foreach ($party as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
  </table>
  <table class="doc-table">
    <thead><tr><th>#</th><th><?= e(__('libelle')) ?></th><th><?= e(__('date')) ?></th><th><?= e(__('montant')) ?></th><th><?= e(__('remarque')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($lines as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td class="text-start"><?= e($l['label']) ?></td><td class="num"><?= e($l['date']) ?></td><td class="num"><?= money($l['amount'], false) ?></td><td><?= e($l['note'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3"><?= e(__('total')) ?></th><th class="num"><?= money($total) ?></th><th></th></tr></tfoot>
  </table>
  <div class="receipt-foot">
    <span><?= e(__('etabli_le')) ?> <?= e(date_ar(today())) ?><?= $by ? __('par') . e($by) : '' ?></span>
    <div class="signs"><div><?= e($signLabel ?? __('signature_du_payeur')) ?></div><div><?= e(__('signature_du_comptable')) ?></div></div>
  </div>
</div>
