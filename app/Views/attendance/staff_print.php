<?php $roles = ['teacher' => 'مدرس', 'admin' => 'إداري', 'accountant' => 'محاسب', 'staff' => 'عامل', 'other' => 'أخرى']; ?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'تقرير حضور الموظفين', 'docSub' => month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th>الاسم</th><th>الوظيفة</th><th>غياب</th><th>غياب مبرر</th><th>تأخر</th></tr></thead>
    <tbody><?php foreach ($employees as $i => $e): $s = $summary[(int) $e['id']] ?? []; ?>
      <tr><td><?= $i + 1 ?></td><td class="text-start"><?= e($e['full_name']) ?></td><td><?= e($roles[$e['role']] ?? $e['role']) ?></td>
        <td><?= (int) ($s['absent'] ?? 0) ?></td><td><?= (int) ($s['excused'] ?? 0) ?></td><td><?= (int) ($s['late'] ?? 0) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="signs"><div>المدير</div></div>
</div>
