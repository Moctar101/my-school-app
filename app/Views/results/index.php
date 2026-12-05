<?php
use App\Models\Curriculum;
$q = ['class_id' => $class['id'] ?? null, 'term' => $term];
$fmt = static fn($v) => $v === null ? '—' : num($v, $v == (int) $v ? 0 : 2);
?>
<div class="page-head">
  <div>
    <h1><?= e(__('releve_des_resultats_du_trimestre')) ?></h1>
    <p><?= $class ? e(Curriculum::levelLabel($class['level_code'], $class['series'])) . ' · ' : '' ?>
      <?= $sheet && !$sheet['primary'] ? __('moyenne_de_la_matiere_moyenne_des') . num($sheet['weight'], 1) . ') ÷ ' . num(1 + $sheet['weight'], 1) . __('moyenne_coefficientee_sur_20') : __('moyenne_total_total_des_notes_maximales') . e($sheet['scale'] ?? 20) ?></p>
  </div>
  <div class="page-actions">
    <?php if ($class): ?><a class="btn btn-outline-secondary" href="<?= e(url('/results', $q + ['print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> <?= e(__('imprimer_le_releve')) ?></span></a>
      <a class="btn btn-outline-secondary" href="<?= e(url('/results/transcripts', $q)) ?>" target="_blank" rel="noopener" title="<?= e(__('bulletin_de_chaque_eleve_sur_une')) ?>"><i class="bi bi-files"></i><span class="d-none d-sm-inline"> <?= e(__('tous_les_bulletins_des_eleves')) ?></span></a><?php endif; ?>
    <?php if (can([1])): ?><a class="btn btn-outline-secondary" href="<?= e(url('/results/log', ['class_id' => $class['id'] ?? null])) ?>" title="<?= e(__('historique_des_modifications_de_notes')) ?>"><i class="bi bi-clock-history"></i><span class="d-none d-sm-inline"> <?= e(__('historique_des_modifications')) ?></span></a><?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('/results/annual', ['class_id' => $class['id'] ?? null])) ?>"><i class="bi bi-trophy"></i><span class="d-none d-sm-inline"> <?= e(__('annuel')) ?></span></a>
    <a class="btn btn-primary" href="<?= e(url('/results/entry', $q)) ?>"><i class="bi bi-pencil-square"></i> <?= e(__('saisie_des_notes')) ?></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/results')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="term" class="form-select" data-autosubmit aria-label="<?= e(__('trimestre_2')) ?>">
    <?php foreach ($terms as $t => $tl): ?><option value="<?= (int) $t ?>"<?= selected($t, $term) ?>><?= e(__('trimestre_2')) ?> <?= e($tl) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$sheet || !$sheet['rows']): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-award', 'title' => __('aucun_eleve_dans_cette_classe')]) ?>
<?php else:
  $rows = $sheet['rows'];
  usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
  [$avgs, $incompleteN] = App\Models\Result::completeAverages($rows);
  $pass = $sheet['pass'];
  $nPlan = count($sheet['plan']);
?>
<?php if ($incompleteN > 0): ?>
  <div class="alert alert-warning" role="status"><i class="bi bi-exclamation-triangle"></i>
    <?= (int) $incompleteN ?> <?= e(__('eleve_s_incomplet_s_il_manque')) ?></div>
<?php endif; ?>
<div class="kpis kpis-sm">
  <div class="kpi"><span class="kpi-label"><?= e(__('moyenne_de_la_classe')) ?></span><span class="kpi-value"><?= $avgs ? num(array_sum($avgs) / count($avgs), 2) : '—' ?></span></div>
  <div class="kpi kpi-good"><span class="kpi-label"><?= e(__('au_dessus_de_la_moyenne_de')) ?><?= num($pass, 1) ?>)</span><span class="kpi-value"><?= count(array_filter($avgs, static fn($a) => $a >= $pass)) ?> / <?= count($avgs) ?></span></div>
  <div class="kpi"><span class="kpi-label"><?= e(__('meilleure_moyenne')) ?></span><span class="kpi-value"><?= $avgs ? num(max($avgs), 2) : '—' ?></span></div>
</div>
<div class="panel p-0 table-scroll">
  <table class="table table-sm align-middle mb-0 sheet-table">
    <thead>
      <tr>
        <th><?= e(__('rang')) ?></th><th class="sticky-col"><?= e(__('eleve')) ?></th>
        <?php foreach ($sheet['plan'] as $s): ?>
          <th class="num" title="<?= e(subject_name($s)) ?>"><?= e(mb_substr(subject_name($s), 0, 14)) ?><small class="d-block"><?= $sheet['primary'] ? '/' . num($s['max_score']) : __('coef_2') . num($s['coefficient'], 1) ?></small></th>
        <?php endforeach; ?>
        <?php if ($sheet['primary']): ?><th class="num"><?= e(__('total')) ?><small class="d-block">/<?= num($sheet['sumMax']) ?></small></th><?php endif; ?>
        <th class="num"><?= e(__('moyenne')) ?><small class="d-block">/<?= num($sheet['scale']) ?></small></th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['avg'] !== null && $r['avg'] < $pass ? 'row-weak' : '' ?>">
        <td class="num fw-bold"><?= $r['rank'] ?? '—' ?></td>
        <td class="sticky-col"><?= e($r['student']['full_name']) ?>
          <?php if ($r['incomplete']): ?><span class="chip chip-warn chip-xs d-table mt-1"><?= e(__('incomplet')) ?> <?= $nPlan - $r['missing'] ?>/<?= $nPlan ?></span><?php endif; ?></td>
        <?php foreach ($sheet['plan'] as $s): $d = $r['detail'][(int) $s['id']] ?? ['avg' => null];
          $lim = $sheet['primary'] ? (float) $s['max_score'] / 2 : 10; ?>
          <td class="num<?= $d['avg'] !== null && $d['avg'] < $lim ? ' text-danger' : '' ?>"
              <?php if (!$sheet['primary'] && $d['avg'] !== null): ?>title="<?= e(__('d1_2')) ?> <?= e($fmt($d['f1'])) ?> · <?= e(__('d2_2')) ?> <?= e($fmt($d['f2'])) ?> · <?= e(__('compo')) ?> <?= e($fmt($d['comp'])) ?>"<?php endif; ?>>
            <?= $d['avg'] === null ? '<span class="text-body-tertiary">—</span>' : $fmt($d['avg']) ?></td>
        <?php endforeach; ?>
        <?php if ($sheet['primary']): ?><td class="num"><?= $r['avg'] === null ? '—' : $fmt($r['total']) ?></td><?php endif; ?>
        <td class="num fw-bold"><?php if ($r['incomplete']): ?><span class="chip chip-warn chip-xs"><?= e(__('incomplet')) ?></span><?php if ($r['avg'] !== null): ?><small class="d-block text-body-secondary fw-normal" title="<?= e(__('moyenne_partielle_des_matieres_saisies_u')) ?>"><?= num($r['avg'], 2) ?>*</small><?php endif; ?><?php else: ?><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?><?php endif; ?></td>
        <td><a class="btn btn-sm btn-light" href="<?= e(url('/results/transcript/' . $r['student']['id'], ['term' => $term])) ?>" target="_blank" rel="noopener" title="<?= e(__('bulletin_de_l_eleve')) ?>"><i class="bi bi-file-earmark-text"></i></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($incompleteN > 0 && !$sheet['primary']): ?><p class="small text-body-secondary mt-2">* <?= e(__('moyenne_partielle_des_matieres_saisies_u_2')) ?></p><?php endif; ?>
<?php if (!$sheet['primary']): ?><p class="small text-body-secondary mt-2"><?= e(__('survolez_une_note_pour_voir_les')) ?></p><?php endif; ?>
<?php endif; ?>
