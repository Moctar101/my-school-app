<?php
use App\Models\Curriculum;
use App\Models\Result;
$rows = $annual['rows'];
usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('resultats_annuels_2') . $class['name'],
      'docSub' => Curriculum::levelLabel($class['level_code'], $class['series']) . ' · ' . ($class['year_name'] ?? '')]) ?>
  <table class="doc-table">
    <thead><tr><th><?= e(__('rang')) ?></th><th><?= e(__('eleve')) ?></th><?php foreach (Result::terms() as $t => $tl): ?><th><?= e(__('t')) ?> <?= $t ?></th><?php endforeach; ?><th><?= e(__('annuel')) ?></th><th><?= e(__('decision')) ?></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= $r['rank'] ?? '—' ?></td><td class="text-start"><?= e($r['student']['full_name']) ?></td>
        <?php foreach (array_keys(Result::terms()) as $t): ?><td><?= !empty($r['partial'][$t]) ? '<span class="incomplete">' . e(__('incomplet')) . '</span>' : (isset($r['terms'][$t]) && $r['terms'][$t] !== null ? num($r['terms'][$t], 2) : '—') ?></td><?php endforeach; ?>
        <td><b><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></b></td><td><?= e(Result::decisionLabel($r['decision'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="signs"><div><?= e(__('conseil_de_classe')) ?></div><div><?= e(__('le_directeur')) ?></div></div>
</div>
