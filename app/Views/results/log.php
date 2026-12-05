<?php
/** سجل تعديل النقاط: كل إدخال أو تعديل أو حذف لدرجة، بالقيمة القديمة والجديدة والمستخدم والوقت */
use App\Models\Curriculum;
$fmt = static fn($v) => $v === null ? '—' : num((float) $v, (float) $v == (int) $v ? 0 : 2);
?>
<div class="page-head">
  <div>
    <h1><?= e(__('historique_des_modifications_de_notes')) ?></h1>
    <p><?= $student ? e(__('lbl.student_colon')) . ' <b>' . e($student['full_name']) . '</b> · ' : '' ?><?= e(__('chaque_note_saisie_modifiee_ou_supprimee')) ?></p>
  </div>
</div>
<form class="filters" method="get" action="<?= e(url('/results/log')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <option value=""><?= e(__('toutes_les_classes')) ?></option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $classId) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-clock-history', 'title' => __('aucune_modification_enregistree'), 'text' => __('l_historique_commence_au_premier_enregis')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-sm align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('heure')) ?></th><th><?= e(__('eleve')) ?></th><th><?= e(__('matiere')) ?></th><th><?= e(__('trimestre_evaluation')) ?></th><th class="num"><?= e(__('ancienne_nouvelle')) ?></th><th><?= e(__('utilisateur')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $kind = $r['old_score'] === null ? 'chip-good' : ($r['new_score'] === null ? 'chip-bad' : 'chip-warn'); ?>
      <tr>
        <td data-label="<?= e(__('heure')) ?>" class="num text-nowrap"><?= e($r['created_at']) ?></td>
        <td data-label="<?= e(__('eleve')) ?>"><a href="<?= e(url('/results/log', ['student_id' => $r['student_id']])) ?>"><?= e($r['full_name']) ?></a></td>
        <td data-label="<?= e(__('matiere')) ?>"><?= e($r['subject_name'] ?? '—') ?></td>
        <td data-label="<?= e(__('trimestre_evaluation')) ?>"><?= e(__('trimestre_2')) ?> <?= e(term_label($r['term'])) ?> · <?= e(Curriculum::evalLabel($r['exam_type'])) ?></td>
        <td data-label="<?= e(__('ancienne_nouvelle')) ?>" class="num"><span class="chip <?= $kind ?>"><?= $fmt($r['old_score']) ?> ← <?= $fmt($r['new_score']) ?></span></td>
        <td data-label="<?= e(__('utilisateur')) ?>"><?= e($r['user_name'] ?? ($r['username'] ?? '—')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
