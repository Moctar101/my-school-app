<?php $roles = ['teacher' => __('enseignant_2'), 'admin' => __('administratif'), 'accountant' => __('comptable'), 'staff' => __('agent'), 'other' => __('autres')]; ?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => __('rapport_de_presence_du_personnel'), 'docSub' => month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th><?= e(__('nom')) ?></th><th><?= e(__('fonction')) ?></th><th><?= e(__('absence')) ?></th><th><?= e(__('absence_justifiee')) ?></th><th><?= e(__('retard_s')) ?></th></tr></thead>
    <tbody><?php foreach ($employees as $i => $e): $s = $summary[(int) $e['id']] ?? []; ?>
      <tr><td><?= $i + 1 ?></td><td class="text-start"><?= e($e['full_name']) ?></td><td><?= e($roles[$e['role']] ?? $e['role']) ?></td>
        <td><?= (int) ($s['absent'] ?? 0) ?></td><td><?= (int) ($s['excused'] ?? 0) ?></td><td><?= (int) ($s['late'] ?? 0) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="signs"><div><?= e(__('le_directeur')) ?></div></div>
</div>
