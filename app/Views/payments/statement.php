<?php
use App\Models\Fee;

$badge = ['paid' => 'ok', 'exempt' => 'muted', 'partial' => 'warn', 'unpaid' => 'bad'];
?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('releve_de_compte_de_l_eleve'), 'docSub' => __('annee_scolaire_2') . $yearName . ' · ' . date_ar(today())]) ?>
  <table class="kv">
    <tr><th><?= e(__('nom_complet')) ?></th><td><?= e($s['full_name']) ?></td><th><?= e(__('matricule')) ?></th><td class="num"><?= e($s['school_number']) ?></td></tr>
    <tr><th><?= e(__('classe')) ?></th><td><?= e($s['class_name']) ?></td><th><?= e(__('frais_mensuels')) ?></th>
      <td><?= $due === null ? __('non_definis') : ($due > 0 ? money($due) : __('exonere')) ?><?= $s['fee_note'] ? ' (' . e($s['fee_note']) . ')' : '' ?></td></tr>
    <?php $g = primary_guardian($s); ?><tr><th><?= e(__('parent_tuteur')) ?></th><td><?= e($g['name'] ?: '—') ?></td><th><?= e(__('telephone')) ?></th><td class="num"><?= e($g['phone'] ?: '—') ?></td></tr>
  </table>

  <table class="doc-table">
    <thead><tr><th><?= e(__('mois_2')) ?></th><th><?= e(__('du_2')) ?></th><th><?= e(__('paye_3')) ?></th><th><?= e(__('reste_a_payer')) ?></th><th><?= e(__('statut')) ?></th><th><?= e(__('dernier_paiement')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="text-start"><?= e($r['label']) ?></td>
        <td class="num"><?= $r['due'] === null ? '—' : money($r['due'], false) ?></td>
        <td class="num"><?= $r['paid'] ? money($r['paid'], false) : '—' ?></td>
        <td class="num"><?= $r['remaining'] === null ? '—' : ($r['remaining'] > 0 ? money($r['remaining'], false) : '0') ?></td>
        <td><span class="st st-<?= e($badge[$r['status']]) ?>"><?= e(Fee::statusLabels()[$r['status']]) ?></span></td>
        <td class="num"><?= e($r['paid_at'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th><?= e(__('total')) ?></th><th class="num"><?= $due === null ? '—' : money($tot['due'], false) ?></th><th class="num"><?= money($tot['paid'], false) ?></th>
        <th class="num"><?= $due === null ? '—' : money($tot['remaining'], false) ?></th><th colspan="2"></th></tr>
    </tfoot>
  </table>

  <?php if ($due !== null): ?>
    <p class="statement-sum"><?= e(__('arrieres_dus_a_ce_jour')) ?> <strong><?= money($tot['overdue']) ?></strong></p>
  <?php endif; ?>

  <?php if ($others): ?>
    <h2 class="doc-h2"><?= e(__('autres_frais')) ?></h2>
    <table class="doc-table">
      <thead><tr><th><?= e(__('libelle')) ?></th><th><?= e(__('date')) ?></th><th><?= e(__('montant')) ?></th><th><?= e(__('mode_de_paiement')) ?></th><th><?= e(__('remarque')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($others as $o): ?>
        <tr><td class="text-start"><?= e(Fee::typeLabel($o['fee_type'])) ?></td><td class="num"><?= e($o['paid_at']) ?></td><td class="num"><?= money($o['amount'], false) ?></td>
          <td><?= e(Fee::methodLabel($o['method'])) ?></td><td><?= e($o['note'] ?: '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <div class="receipt-foot"><span><?= e(__('etabli_le')) ?> <?= e(date_ar(today())) ?></span><div class="signs"><div><?= e(__('signature_du_comptable')) ?></div><div><?= e(__('cachet_de_l_etablissement')) ?></div></div></div>
</div>
