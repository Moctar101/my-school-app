<?php
$labels = App\Controllers\AttendanceController::statuses();
$count = array_count_values(array_column($rows, 'status'));
?>
<div class="receipt">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('avis_d_absence'), 'docSub' => month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]) ?>
  <p><?= e(__('m_mme')) ?> <?= e(primary_guardian($student)['name'] ?: __('parent_de_l_eleve')) ?> <?= e(__('p456')) ?></p>
  <p><?= e(__('nous_vous_informons_que_votre_enfant')) ?> <strong><?= e($student['full_name']) ?></strong> <?= e(__('classe_2')) ?> <?= e($student['class_name']) ?><?= e(__('matricule_2')) ?> <?= e($student['school_number']) ?>)
    <?= e(__('a_enregistre_ce_mois_ci')) ?> <strong><?= (int) ($count['absent'] ?? 0) ?></strong> <?= e(__('absence_s_non_justifiee_s')) ?> <strong><?= (int) ($count['excused'] ?? 0) ?></strong> <?= e(__('absence_s_justifiee_s_et')) ?><strong><?= (int) ($count['late'] ?? 0) ?></strong> <?= e(__('retard_s_2')) ?></p>
  <table class="doc-table">
    <thead><tr><th><?= e(__('date')) ?></th><th><?= e(__('jour')) ?></th><th><?= e(__('periode_seance_2')) ?></th><th><?= e(__('type')) ?></th><th><?= e(__('remarque')) ?></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="num"><?= e($r['date']) ?></td><td><?= e(weekday_ar($r['date'])) ?></td><td><?= e(period_name((string) $r['period'])) ?><?= $r['subject_name'] ? ' (' . e($r['subject_name']) . ')' : '' ?></td><td><?= e($labels[$r['status']] ?? $r['status']) ?></td><td><?= e($r['note'] ?: '—') ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <p><?= e(__('merci_de_suivre_l_assiduite_de')) ?></p>
  <div class="signs"><div><?= e(__('cachet_et_signature_de_l_administration')) ?></div><div><?= e(__('vu_et_signature_du_parent')) ?></div></div>
</div>
