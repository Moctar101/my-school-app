<?php
use App\Models\Curriculum;
use App\Models\Result;
$rows = $annual['rows'];
usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
?>
<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'النتائج السنوية — ' . $class['name'],
      'docSub' => Curriculum::levelLabel($class['level_code'], $class['series']) . ' · ' . ($class['year_name'] ?? '')]) ?>
  <table class="doc-table">
    <thead><tr><th>الرتبة</th><th>التلميذ</th><?php foreach (Result::TERMS as $t => $tl): ?><th>ف <?= $t ?></th><?php endforeach; ?><th>السنوي</th><th>القرار</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= $r['rank'] ?? '—' ?></td><td class="text-start"><?= e($r['student']['full_name']) ?></td>
        <?php foreach (array_keys(Result::TERMS) as $t): ?><td><?= !empty($r['partial'][$t]) ? '<span class="incomplete">ناقص</span>' : (isset($r['terms'][$t]) && $r['terms'][$t] !== null ? num($r['terms'][$t], 2) : '—') ?></td><?php endforeach; ?>
        <td><b><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></b></td><td><?= e($r['decision'] ?? Result::PENDING) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="signs"><div>مجلس القسم</div><div>المدير</div></div>
</div>
