<?php use App\Models\Result; ?>
<div class="page-head">
  <div><h1><?= e(__('resultats_annuels')) ?></h1><p><?= e(Result::annualFormula()) ?><?= e(__('pas_de_decision_tant_qu_elles')) ?> <?= $annual ? num($annual['pass'], 1) . __('sur') . num($annual['scale']) : '' ?> <?= e(__('depuis_les_parametres')) ?></p></div>
  <?php if ($class): ?><div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/results/annual', ['class_id' => $class['id'], 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> <?= e(__('imprimer')) ?></a></div><?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/results/annual')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$annual || !$annual['rows']): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-trophy', 'title' => __('aucune_donnee_3')]) ?>
<?php else:
  $rows = $annual['rows'];
  usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
  $decided = array_filter($rows, static fn($r) => $r['decision'] !== null);
  $passN = count(array_filter($decided, static fn($r) => $r['decision'] === 'pass'));
  $pending = count($rows) - count($decided);
?>
<?php if ($pending > 0): ?>
  <div class="alert alert-info" role="status"><i class="bi bi-info-circle"></i>
    <?= (int) $pending ?> <?= e(__('eleve_s_sans_decision_car_les')) ?></div>
<?php endif; ?>
<div class="kpis kpis-sm">
  <div class="kpi kpi-good"><span class="kpi-label"><?= e(__('admis_2')) ?></span><span class="kpi-value"><?= $passN ?></span></div>
  <div class="kpi kpi-alert"><span class="kpi-label"><?= e(__('redoublants')) ?></span><span class="kpi-value"><?= count($decided) - $passN ?></span></div>
  <div class="kpi"><span class="kpi-label"><?= e(__('taux_de_reussite')) ?></span><span class="kpi-value"><?= $decided ? num($passN / count($decided) * 100) . '%' : '—' ?></span></div>
</div>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('rang')) ?></th><th><?= e(__('eleve')) ?></th><?php foreach (Result::terms() as $t => $tl): ?><th class="num"><?= e(__('trimestre_2')) ?> <?= e($tl) ?></th><?php endforeach; ?><th class="num"><?= e(__('annuel')) ?></th><th><?= e(__('decision')) ?></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr class="<?= $r['decision'] === 'repeat' ? 'row-weak' : '' ?>">
        <td class="num fw-bold"><?= $r['rank'] ?? '—' ?></td>
        <td data-label="<?= e(__('eleve')) ?>"><?= e($r['student']['full_name']) ?></td>
        <?php foreach (Result::terms() as $t => $tl): ?><td data-label="<?= e(__('trimestre_2')) ?> <?= e($tl) ?>" class="num"><?php if (!empty($r['partial'][$t])): ?><span class="chip chip-warn chip-xs"><?= e(__('incomplet')) ?></span><?php else: ?><?= isset($r['terms'][$t]) && $r['terms'][$t] !== null ? num($r['terms'][$t], 2) : '—' ?><?php endif; ?></td><?php endforeach; ?>
        <td data-label="<?= e(__('annuel')) ?>" class="num fw-bold"><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></td>
        <td data-label="<?= e(__('decision')) ?>"><?php if ($r['decision']): ?><span class="chip <?= $r['decision'] === 'pass' ? 'chip-good' : 'chip-bad' ?>"><?= e(Result::decisionLabel($r['decision'])) ?></span><?php else: ?><span class="chip chip-muted"><?= e(Result::decisionLabel(null)) ?></span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php endif; ?>
