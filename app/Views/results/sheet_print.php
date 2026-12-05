<?php
use App\Models\Curriculum;
$rows = $sheet['rows'];
usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
$fmt = static fn($v) => $v === null ? '' : num($v, $v == (int) $v ? 0 : 2);
?>
<div class="sheet landscape">
  <?php App\Core\View::partial('print_header', [
      'docTitle' => __('releve_des_resultats') . $class['name'],
      'docSub' => __('trimestre_3') . term_label($term) . ' · ' . Curriculum::levelLabel($class['level_code'], $class['series']) . ' · ' . ($class['year_name'] ?? ''),
  ]) ?>
  <table class="doc-table small-text">
    <thead><tr><th><?= e(__('rang')) ?></th><th><?= e(__('eleve')) ?></th>
      <?php foreach ($sheet['plan'] as $s): ?><th><?= e(subject_name($s)) ?><br><?= $sheet['primary'] ? '/' . num($s['max_score']) : __('c') . num($s['coefficient'], 1) ?></th><?php endforeach; ?>
      <?php if ($sheet['primary']): ?><th><?= e(__('total')) ?><br>/<?= num($sheet['sumMax']) ?></th><?php endif; ?><th><?= e(__('moyenne')) ?><br>/<?= num($sheet['scale']) ?></th><th><?= e(__('appreciation')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= $r['rank'] ?? '—' ?></td>
        <td class="text-start"><?= e($r['student']['full_name']) ?></td>
        <?php foreach ($sheet['plan'] as $s): ?><td><?= $fmt($r['detail'][(int) $s['id']]['avg'] ?? null) ?></td><?php endforeach; ?>
        <?php if ($sheet['primary']): ?><td><?= $r['avg'] === null ? '—' : $fmt($r['total']) ?></td><?php endif; ?>
        <td><?php if ($r['incomplete']): ?><span class="incomplete"><?= e(__('incomplet')) ?></span><?php else: ?><b><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></b><?php endif; ?></td>
        <td><?= $r['incomplete'] ? '' : e(App\Models\Result::appreciation($r['avg'], $sheet['scale'], $sheet['primary'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (array_filter($rows, static fn($r) => $r['incomplete'])): ?><p class="small-text"><?= e(__('incomplet_il_manque_la_note_d')) ?></p><?php endif; ?>
  <div class="signs"><div><?= e(__('instituteur_professeur_principal')) ?></div><div><?= e(__('le_directeur')) ?></div></div>
</div>
