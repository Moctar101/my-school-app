<?php use App\Models\Curriculum;
$primary = Curriculum::isPrimary($class['level_code'] ?? null);
$fmt = static fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
$lastEval = end($evals);
$filled = 0;
foreach ($existing as $ex) { $filled += count($ex); }
?>
<div class="page-head">
  <div>
    <h1><?= e(__('saisie_des_notes')) ?></h1>
    <p><?= $class && !$primary ? __('matiere_complete_les_deux_devoirs_et') : __('fondamental_note_de_composition_du_trime') ?>
      Enter <?= e(__('descend_a_l_eleve_suivant_on')) ?></p>
  </div>
  <?php if (empty($teacher)): ?>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/results', ['class_id' => $class['id'] ?? null, 'term' => $term])) ?>"><i class="bi bi-table"></i> <?= e(__('releve_de_la_classe')) ?></a></div>
  <?php endif; ?>
</div>

<form class="filters" method="get" action="<?= e(url($action)) ?>">
  <?php if (!empty($teacher)): ?>
  <select name="a" class="form-select" data-autosubmit aria-label="<?= e(__('classe_et_matiere')) ?>">
    <?php foreach ($mine as $m): ?><option value="<?= (int) $m['id'] ?>"<?= selected($m['id'], $assign['id'] ?? '') ?>><?= e($m['class_name'] . ' — ' . $m['subject_name']) ?></option><?php endforeach; ?>
  </select>
  <?php else: ?>
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="subject_id" class="form-select" data-autosubmit aria-label="<?= e(__('matiere')) ?>">
    <?php foreach ($plan as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $subject['id'] ?? '') ?>><?= e(subject_name($s)) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
  <select name="term" class="form-select" data-autosubmit aria-label="<?= e(__('trimestre_2')) ?>">
    <?php foreach ($terms as $t => $tl): ?><option value="<?= (int) $t ?>"<?= selected($t, $term) ?>><?= e(__('trimestre_2')) ?> <?= e($tl) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => !empty($teacher) ? __('aucune_affectation_pour_l_instant') : __('aucune_classe'), 'text' => !empty($teacher) ? __('le_directeur_vous_affecte_vos_classes') : '']) ?>
<?php elseif (!$plan || !$subject): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-journal-bookmark', 'title' => __('aucune_matiere_pour_cette_classe')]) ?>
<?php elseif (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => __('aucun_eleve_dans_cette_classe')]) ?>
<?php else: ?>
<?php if (!empty($lockInfo)): ?>
  <div class="alert alert-<?= $locked ? 'danger' : 'info' ?> d-flex gap-2 align-items-start"><i class="bi bi-<?= $locked ? 'lock-fill' : 'unlock' ?>"></i><div><?= e($lockInfo) ?></div></div>
<?php endif; ?>
<form method="post" action="<?= e(url($action)) ?>" class="grades" data-grades
      data-draft-key="grades:<?= (int) sid() ?>:<?= (int) $class['id'] ?>:<?= (int) $subject['id'] ?>:<?= (int) $term ?>"
      data-weight="<?= e((string) max(0.0, (float) App\Core\Settings::get('comp_weight', 2))) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>">
  <input type="hidden" name="term" value="<?= e($term) ?>">
  <div class="roll-head">
    <strong><?= e(subject_name($subject)) ?></strong> · <?= e($class['name']) ?> · <?= e(__('trimestre_2')) ?> <?= e(term_label($term)) ?>
    · <?= e(__('note_sur')) ?> <b class="num"><?= num($max) ?></b>
    <?php if (!$primary): ?> · <?= e(__('coef')) ?> <span class="coef-badge num"><?= num($subject['coefficient'], 1) ?></span><?php endif; ?>
  </div>
  <div class="draft-banner" data-draft-banner hidden>
    <i class="bi bi-cloud-slash"></i>
    <span><?= e(__('un_brouillon_non_enregistre_existe_pour')) ?> <bdi data-draft-time></bdi>.</span>
    <button type="button" class="btn btn-sm btn-primary" data-draft-restore><?= e(__('le_recuperer')) ?></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-draft-discard><?= e(__('l_ignorer')) ?></button>
  </div>
  <div class="grade-table-wrap">
    <table class="grade-table<?= $primary ? ' is-primary' : '' ?>">
      <thead>
        <tr>
          <th class="gt-num">#</th>
          <th class="gt-name"><?= e(__('eleve')) ?></th>
          <?php foreach ($evals as $ev): ?><th class="gt-score"><?= e($primary ? __('note') : ['فرض1' => __('d1'), 'فرض2' => __('d2'), 'امتحان' => __('composition')][$ev] ?? $ev /* i18n-data: رموز التقييم */) ?></th><?php endforeach; ?>
          <?php if (!$primary): ?><th class="gt-avg"><?= e(__('moyenne')) ?></th><?php endif; ?>
          <th class="gt-note"><?= e(__('remarque')) ?></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($students as $i => $s): $enr = (int) $s['enrollment_id']; $ex = $existing[$enr] ?? []; ?>
        <tr data-row>
          <td class="gt-num num"><?= $i + 1 ?></td>
          <th class="gt-name" scope="row"><?= e($s['full_name']) ?></th>
          <?php foreach ($evals as $c => $ev): ?>
          <td class="gt-score"><input class="form-control grade-input num" name="score[<?= e($ev) ?>][<?= $enr ?>]" inputmode="decimal"
              data-max="<?= e($max) ?>" data-eval="<?= e($ev) ?>" data-col="<?= $c ?>" value="<?= e($fmt($ex[$ev]['score'] ?? null)) ?>" autocomplete="off"
              aria-label="<?= e($s['full_name'] . ' — ' . Curriculum::evalLabel($ev)) ?>"<?= $locked ? ' disabled' : '' ?>></td>
          <?php endforeach; ?>
          <?php if (!$primary): ?><td class="gt-avg num" data-avg></td><?php endif; ?>
          <td class="gt-note"><input class="form-control form-control-sm grade-note" name="note[<?= $enr ?>]" maxlength="255" placeholder="<?= e(__('remarque')) ?>"
              value="<?= e($ex[$lastEval]['note'] ?? '') ?>" aria-label="<?= e(__('remarque_2') . $s['full_name']) ?>"<?= $locked ? ' disabled' : '' ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="sticky-bar">
    <span><b data-filled-count><?= $filled ?></b> / <?= count($students) * count($evals) ?> <?= e(__('saisie_s')) ?> <small class="text-muted" data-draft-state></small></span>
    <?php if (!$locked): ?>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-outline-primary"><?= e(__('enregistrer')) ?></button>
      <button type="submit" name="next" value="1" class="btn btn-primary"><?= !empty($teacher) ? __('enregistrer_et_suivant') : __('enregistrer_et_matiere_suivante') ?> <i class="bi bi-arrow-left"></i></button>
    </div>
    <?php endif; ?>
  </div>
</form>
<?php endif; ?>
