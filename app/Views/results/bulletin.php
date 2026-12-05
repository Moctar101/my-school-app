<?php
/** بطاقة نتائج الإعدادي والثانوي (فرضان + امتحان، بالضوارب) */
use App\Models\Curriculum;
use App\Models\Result;
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, 2);
$sumCoef = 0;
$sumProd = 0;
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
        <span class="tr-fill"><?= e(__('etablissement_4')) ?> <?= e(school_name()) ?></span></td>
      <td class="tr-mid"><img src="<?= e(url('/logo')) ?>" alt="" class="tr-logo">
        <div class="tr-title"><?= e(__('bulletin_trimestriel')) ?> <?= e(term_label($term)) ?></div><div>Bulletin de notes</div><div><?= e($yearName) ?></div></td>
      <td class="tr-fr" dir="ltr">République Islamique de Mauritanie<br>Honneur - Fraternité - Justice<br>Ministère de l'Éducation Nationale<br>
        <span class="tr-fill">DREN : <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill">Établissement : <?= e(setting('school_name_fr') ?: school_name()) ?></span></td>
    </tr></table>

    <table class="tr-student"><tr>
      <td><?= e(__('nom_2')) ?> <b><?= e($student['full_name']) ?></b></td>
      <td><?= e(__('n_3')) ?> <b class="num"><?= e($student['school_number']) ?></b></td>
      <td><?= e(__('classe_4')) ?> <b><?= e(Curriculum::levelLabel($class['level_code'], $class['series'])) ?></b></td>
    </tr></table>

    <table class="tr-grades">
      <thead><tr><th><?= e(__('matiere')) ?></th><th><?= e(__('devoir_1_2')) ?></th><th><?= e(__('devoir_2_2')) ?></th><th><?= e(__('moyenne_des_devoirs')) ?></th><th><?= e(__('composition_2')) ?></th><th><?= e(__('moyenne_de_la_matiere')) ?></th><th><?= e(__('coef')) ?></th><th><?= e(__('moyenne_x_coef')) ?></th><th><?= e(__('appreciation')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s):
        $d = $detail[(int) $s['id']] ?? ['f1' => null, 'f2' => null, 'dev' => null, 'comp' => null, 'avg' => null];
        $coef = (float) $s['coefficient'];
        $prod = $d['avg'] === null ? null : $d['avg'] * $coef;
        if ($prod !== null) { $sumCoef += $coef; $sumProd += $prod; } ?>
        <tr>
          <td><?= e(subject_name($s)) ?></td>
          <td class="num"><?= $fmt($d['f1']) ?></td><td class="num"><?= $fmt($d['f2']) ?></td><td class="num"><?= $fmt($d['dev']) ?></td>
          <td class="num"><?= $fmt($d['comp']) ?></td><td class="num"><b><?= $fmt($d['avg']) ?></b></td>
          <td class="num"><?= num($coef, $coef == (int) $coef ? 0 : 1) ?></td><td class="num"><?= $fmt($prod) ?></td>
          <td><?= e(Result::appreciation($d['avg'], 20)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="tr-current"><td><?= e(__('total')) ?></td><td colspan="5"></td><td class="num"><?= num($sumCoef, fmod($sumCoef, 1.0) == 0.0 ? 0 : 1) ?></td><td class="num"><?= num($sumProd, 2) ?></td><td></td></tr>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td><?= e(__('moyenne_du_trimestre')) ?></td><td class="num big"><?php if ($mine && $mine['incomplete']): ?><span class="incomplete"><?= e(__('incomplet')) ?></span><?php else: ?><?= $mine && $mine['avg'] !== null ? num($mine['avg'], 2) : '' ?> / 20<?php endif; ?></td>
        <td><?= e(__('rang')) ?></td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td>
        <td><?= e(__('absences_2')) ?></td><td class="num"><?= (int) $absences ?></td></tr>
      <tr>
        <?php foreach (Result::terms() as $t => $tl): $td = $termData[$t] ?? null; ?>
          <td><?= e(__('trimestre_2')) ?> <?= e($tl) ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">' . e(__('incomplet')) . '</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '—') ?></td>
        <?php endforeach; ?>
      </tr>
      <?php if ($showAnnual): ?>
      <tr><td colspan="2"><?= e(__('moyenne_annuelle_2')) ?></td><td colspan="2" class="num big"><?= $general !== null ? num($general, 2) : '—' ?> / 20</td>
        <td><?= e(__('decision')) ?></td><td><b><?= e(Result::decisionLabel($decision)) ?></b></td></tr>
      <?php endif; ?>
      <tr><td colspan="6" class="tr-notes"><?= e(__('observations_du_conseil_de_classe')) ?> <?php if ($mine && $mine['incomplete']): ?><b><?= e(__('incomplet')) ?></b>: <?= e(__('notes_non_saisies')) ?> <?= (int) $mine['missing'] ?> <?= e(__('matiere_s_donc_ni_moyenne_ni')) ?><?php else: ?><?= e(Result::appreciation($mine['avg'] ?? null, 20)) ?><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td><?= e(__('professeur_principal')) ?><br><span dir="ltr">Professeur principal</span></td>
      <td><?= e(__('le_directeur')) ?><br><span dir="ltr">Le directeur</span><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
      <td><?= e(__('parent_tuteur')) ?><br><span dir="ltr">Le parent</span></td>
    </tr></table>
  </div>
</div>
