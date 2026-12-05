<?php
/** بطاقة نتائج الإعدادي والثانوي (فرضان + امتحان، بالضوارب) — بالعربية أو الفرنسية أو ثنائية اللغة ($D)
 * @var App\Core\DocLang $D */
use App\Models\Result;
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, 2);
$sumCoef = 0;
$sumProd = 0;
$primary = false;
?>
<?php require __DIR__ . '/_tr_switch.php'; ?>
<div class="sheet transcript" dir="<?= e($D->dir()) ?>">
  <div class="tr-frame">
    <?php require __DIR__ . '/_tr_head.php'; ?>

    <table class="tr-grades">
      <thead><tr><th><?= $D->t('doc.subject') ?></th><th><?= $D->t('doc.d1') ?></th><th><?= $D->t('doc.d2') ?></th><th><?= $D->t('doc.dev') ?></th><th><?= $D->t('doc.comp') ?></th><th><?= $D->t('doc.avg') ?></th><th><?= $D->t('doc.coef') ?></th><th><?= $D->t('doc.prod') ?></th><th><?= $D->t('doc.appr') ?></th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s):
        $d = $detail[(int) $s['id']] ?? ['f1' => null, 'f2' => null, 'dev' => null, 'comp' => null, 'avg' => null];
        $coef = (float) $s['coefficient'];
        $prod = $d['avg'] === null ? null : $d['avg'] * $coef;
        if ($prod !== null) { $sumCoef += $coef; $sumProd += $prod; }
        $ak = Result::appreciationKey($d['avg'], 20); ?>
        <tr>
          <td><?= $D->subject($s) ?></td>
          <td class="num"><?= $fmt($d['f1']) ?></td><td class="num"><?= $fmt($d['f2']) ?></td><td class="num"><?= $fmt($d['dev']) ?></td>
          <td class="num"><?= $fmt($d['comp']) ?></td><td class="num"><b><?= $fmt($d['avg']) ?></b></td>
          <td class="num"><?= num($coef, $coef == (int) $coef ? 0 : 1) ?></td><td class="num"><?= $fmt($prod) ?></td>
          <td><?= $ak ? $D->t($ak) : '' ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="tr-current"><td><?= $D->t('doc.total') ?></td><td colspan="5"></td><td class="num"><?= num($sumCoef, fmod($sumCoef, 1.0) == 0.0 ? 0 : 1) ?></td><td class="num"><?= num($sumProd, 2) ?></td><td></td></tr>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td><?= $D->t('doc.term_average') ?></td><td class="num big"><?php if ($mine && $mine['incomplete']): ?><span class="incomplete"><?= $D->t('doc.incomplete') ?></span><?php else: ?><?= $mine && $mine['avg'] !== null ? num($mine['avg'], 2) : '' ?> / 20<?php endif; ?></td>
        <td><?= $D->t('doc.rank') ?></td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td>
        <td><?= $D->t('doc.absences') ?></td><td class="num"><?= (int) $absences ?></td></tr>
      <tr>
        <?php foreach (array_keys(Result::terms()) as $t): $td = $termData[$t] ?? null; ?>
          <td><?= $D->tk('doc.term_avg', ['term' => 'term.long.' . $t]) ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">' . $D->t('doc.incomplete') . '</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '—') ?></td>
        <?php endforeach; ?>
      </tr>
      <?php if ($showAnnual): ?>
      <tr><td colspan="2"><?= $D->t('doc.annual') ?></td><td colspan="2" class="num big"><?= $general !== null ? num($general, 2) : '—' ?> / 20</td>
        <td><?= $D->t('doc.decision') ?></td><td><b><?= $D->t(Result::decisionKey($decision, $student['gender'] ?? null)) ?></b></td></tr>
      <?php endif; ?>
      <tr><td colspan="6" class="tr-notes"><?= $D->t('doc.council') ?> <?php if ($mine && $mine['incomplete']): ?><b><?= $D->t('doc.incomplete') ?></b>: <?= $D->t('doc.missing', ['n' => (int) $mine['missing']]) ?><?php elseif ($ak = Result::appreciationKey($mine['avg'] ?? null, 20)): ?><b><?= $D->t($ak) ?></b><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td><?= $D->t('doc.main_teacher') ?></td>
      <td><?= $D->t('doc.director') ?><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
      <td><?= $D->t('doc.parent') ?></td>
    </tr></table>
  </div>
</div>
