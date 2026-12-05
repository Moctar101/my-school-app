<?php
/** كشف درجات التعليم الأساسي (الصيغة الرسمية ثنائية اللغة) */
use App\Models\Curriculum;
use App\Models\Result;
$termFr = [1 => '1er trimestre', 2 => '2è trimestre', 3 => '3è trimestre'];
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, $v == (int) $v ? 0 : 2);
$scale = $sheet['scale'];
?>
<?php if (empty($bulk)): ?>
<div class="no-print term-switch">
  <?php foreach (Result::terms() as $t => $tl): ?>
    <a class="pbtn<?= $t === $term ? ' primary' : '' ?>" href="<?= e(url('/results/transcript/' . $student['id'], ['term' => $t, 'year_id' => $class['school_year_id']])) ?>"><?= e(__('trimestre_2')) ?> <?= e($tl) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="sheet transcript">
  <div class="tr-frame">
    <table class="tr-head"><tr>
      <td class="tr-ar"><?= e(__('republique_islamique_de_mauritanie')) ?><br><?= e(__('honneur_fraternite_justice')) ?><br><?= e(__('ministere_de_l_education_nationale_et')) ?><br>
        <span class="tr-fill"><?= e(__('direction_regionale_de_l_education')) ?> <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill"><?= e(__('inspection_departementale')) ?> <?= e(setting('iden') ?: '..................') ?></span><br>
        <span class="tr-fill"><?= e(__('etablissement_2')) ?> <?= e(school_name()) ?></span></td>
      <td class="tr-mid"><img src="<?= e(url('/logo')) ?>" alt="" class="tr-logo">
        <div class="tr-title"><?= e(__('releve_de_notes_du_trimestre')) ?> <?= e(term_label($term)) ?></div>
        <div>Relevé de notes — <?= e($termFr[$term] ?? '') ?></div><div><?= e($yearName) ?></div></td>
      <td class="tr-fr" dir="ltr">République Islamique de Mauritanie<br>Honneur - Fraternité - Justice<br>Ministère de l'Éducation Nationale et de la Réforme du SE<br>
        <span class="tr-fill">DREN : <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill">IDEN : <?= e(setting('iden') ?: '..................') ?></span><br>
        <span class="tr-fill">École : <?= e(setting('school_name_fr') ?: school_name()) ?></span></td>
    </tr></table>

    <table class="tr-student"><tr>
      <td><?= e(__('nom_2')) ?> <b><?= e($student['full_name']) ?></b></td>
      <td><?= e(__('n_3')) ?> <b class="num"><?= e($student['school_number']) ?></b></td>
      <td><?= e(__('classe_4')) ?> <b><?= e(Curriculum::levels()[$class['level_code'] ?? ''] ?? $class['name']) ?></b></td>
    </tr></table>

    <table class="tr-grades">
      <thead><tr><th><?= e(__('matieres')) ?></th><th><?= e(__('notes')) ?></th><th dir="ltr">Notes</th><th dir="ltr">Matières</th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s): $sc = $detail[(int) $s['id']]['score'] ?? null; ?>
        <tr><td><?= e(subject_name($s)) ?></td><td class="num"><?= $fmt($sc) ?> / <?= num($s['max_score']) ?></td>
          <td class="num" dir="ltr"><?= $fmt($sc) ?> / <?= num($s['max_score']) ?></td><td dir="ltr"><?= e($s['name_fr'] ?? '') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td><?= e(__('total')) ?></td><td class="num"><?= $mine ? $fmt($mine['total']) : '' ?> / <?= num($sheet['sumMax']) ?></td><td dir="ltr">Total</td>
        <td><?= e(__('rang')) ?></td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td><td dir="ltr">Rang</td></tr>
      <?php foreach (Result::terms() as $t => $tl): $td = $termData[$t] ?? null; ?>
      <tr<?= $t === $term ? ' class="tr-current"' : '' ?>>
        <td><?= e(__('moyenne_du_trimestre')) ?> <?= $t ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">' . e(__('incomplet')) . '</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '') . ' / ' . num($scale) ?></td><td dir="ltr">M. <?= e($termFr[$t]) ?></td>
        <?php if ($t === 1): ?><td rowspan="3"><?= e(__('moyenne_generale')) ?></td><td rowspan="3" class="num big"><?= $general !== null ? num($general, 2) : '' ?> / <?= num($scale) ?></td><td rowspan="3" dir="ltr">Moyenne générale</td><?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <tr><td colspan="3"><?= e(__('absences_3')) ?> <?= (int) $absences ?></td><td colspan="3"><?php if ($showAnnual): ?><?= e(__('decision_2')) ?> <b><?= e(Result::decisionLabel($decision)) ?></b><?php endif; ?></td></tr>
      <tr><td colspan="6" class="tr-notes"><?= e(__('observations')) ?> <?php if ($mine && $mine['incomplete']): ?><b><?= e(__('incomplet_2')) ?></b>: <?= (int) $mine['missing'] ?> <?= e(__('matiere_s_sans_note')) ?><?php else: ?><?= e(Result::appreciation($mine['avg'] ?? null, $scale, true)) ?><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td><?= e(__('l_instituteur')) ?><br><span dir="ltr">L'enseignant</span></td>
      <td><?= e(__('le_directeur')) ?><br><span dir="ltr">Le directeur</span><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
    </tr></table>
  </div>
</div>
