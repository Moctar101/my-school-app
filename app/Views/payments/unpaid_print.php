<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('eleves_en_retard_de_paiement'), 'docSub' => ($mode === 'all' ? __('arrieres') : __('frais_de')) . $label . ' · ' . count($rows) . __('eleve_s_2') . date_ar(today())]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th><?= e(__('n')) ?></th><th><?= e(__('eleve')) ?></th><th><?= e(__('classe')) ?></th><th><?= e(__('mois')) ?></th><th><?= e(__('reste_a_payer')) ?></th><th><?= e(__('parent_tuteur')) ?></th><th><?= e(__('telephone')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><td class="num"><?= e($r['school_number']) ?></td><td class="text-start"><?= e($r['full_name']) ?></td><td><?= e($r['class_name']) ?></td>
        <td><?= e($r['months_label']) ?></td><td class="num"><?= $r['remaining'] !== null ? money($r['remaining'], false) : '—' ?></td>
        <td><?= e($r['wa_name'] ?: '—') ?></td><td class="num"><?= e($r['wa_phone'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($totalRemaining > 0): ?><tfoot><tr><th colspan="5"><?= e(__('total')) ?></th><th class="num"><?= money($totalRemaining, false) ?></th><th colspan="2"></th></tr></tfoot><?php endif; ?>
  </table>
</div>
