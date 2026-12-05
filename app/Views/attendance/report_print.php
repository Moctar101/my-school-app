<?php $cell = static fn(array $c, string $k) => isset($c[$k]) ? $c[$k]['n'] : 0; ?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'تقرير الغياب الشهري — ' . ($class['name'] ?? ''),
      'docSub' => month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th>التلميذ</th><th>غياب غير مبرر</th><th>غياب مبرر</th><th>تأخر</th><th>المجموع</th></tr></thead>
    <tbody><?php foreach ($students as $i => $s): $c = $counts[(int) $s['id']] ?? []; ?>
      <tr><td><?= $i + 1 ?></td><td class="text-start"><?= e($s['full_name']) ?></td><td><?= $cell($c, 'absent') ?></td><td><?= $cell($c, 'excused') ?></td><td><?= $cell($c, 'late') ?></td>
        <td><b><?= $cell($c, 'absent') + $cell($c, 'excused') + $cell($c, 'late') ?></b></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="signs"><div>المراقب</div><div>المدير</div></div>
</div>
