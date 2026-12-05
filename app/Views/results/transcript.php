<?php
/** كشف درجات التعليم الأساسي — بالعربية أو الفرنسية أو ثنائي اللغة ($D)
 * @var App\Core\DocLang $D */
use App\Models\Result;
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, $v == (int) $v ? 0 : 2);
$scale = $sheet['scale'];
$primary = true;
$apprKey = $mine && !$mine['incomplete'] ? Result::appreciationKey($mine['avg'] ?? null, $scale, true) : null;
?>
<?php require __DIR__ . '/_tr_switch.php'; ?>
<div class="sheet transcript" dir="<?= e($D->dir()) ?>">
  <div class="tr-frame">
    <?php require __DIR__ . '/_tr_head.php'; ?>

    <table class="tr-grades">
      <thead><tr><th><?= $D->t('doc.subjects') ?></th><th><?= $D->t('doc.notes') ?></th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s): $sc = $detail[(int) $s['id']]['score'] ?? null; ?>
        <tr><td><?= $D->subject($s) ?></td><td class="num"><?= $fmt($sc) ?> / <?= num($s['max_score']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td><?= $D->t('doc.total') ?></td><td class="num"><?= $mine ? $fmt($mine['total']) : '' ?> / <?= num($sheet['sumMax']) ?></td>
        <td><?= $D->t('doc.rank') ?></td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td></tr>
      <?php foreach (array_keys(Result::terms()) as $t): $td = $termData[$t] ?? null; ?>
      <tr<?= $t === $term ? ' class="tr-current"' : '' ?>>
        <td><?= $D->tk('doc.term_avg', ['term' => 'term.long.' . $t]) ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">' . $D->t('doc.incomplete') . '</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '') . ' / ' . num($scale) ?></td>
        <?php if ($t === 1): ?><td rowspan="3"><?= $D->t('doc.general') ?></td><td rowspan="3" class="num big"><?= $general !== null ? num($general, 2) : '' ?> / <?= num($scale) ?></td><?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <tr><td colspan="2"><?= $D->t('doc.absences') ?> <?= (int) $absences ?></td><td colspan="2"><?php if ($showAnnual): ?><?= $D->t('doc.decision') ?> <b><?= $D->t(Result::decisionKey($decision, $student['gender'] ?? null)) ?></b><?php endif; ?></td></tr>
      <tr><td colspan="4" class="tr-notes"><?= $D->t('doc.observations') ?> <?php if ($mine && $mine['incomplete']): ?><b><?= $D->t('doc.incomplete') ?></b>: <?= $D->t('doc.missing', ['n' => (int) $mine['missing']]) ?><?php elseif ($apprKey): ?><b><?= $D->t($apprKey) ?></b><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td><?= $D->t('doc.teacher') ?></td>
      <td><?= $D->t('doc.director') ?><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
      <td><?= $D->t('doc.parent') ?></td>
    </tr></table>
  </div>
</div>
