<?php
use App\Models\Curriculum;
$rows = $sheet['rows'];
usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
$fmt = static fn($v) => $v === null ? '' : num($v, $v == (int) $v ? 0 : 2);
?>
<div class="sheet landscape">
  <?php App\Core\View::partial('print_header', [
      'docTitle' => 'كشف نتائج ' . $class['name'],
      'docSub' => 'الفصل ' . term_label($term) . ' · ' . Curriculum::levelLabel($class['level_code'], $class['series']) . ' · ' . ($class['year_name'] ?? ''),
  ]) ?>
  <table class="doc-table small-text">
    <thead><tr><th>الرتبة</th><th>التلميذ</th>
      <?php foreach ($sheet['plan'] as $s): ?><th><?= e($s['name_ar']) ?><br><?= $sheet['primary'] ? '/' . num($s['max_score']) : 'ض' . num($s['coefficient'], 1) ?></th><?php endforeach; ?>
      <?php if ($sheet['primary']): ?><th>المجموع<br>/<?= num($sheet['sumMax']) ?></th><?php endif; ?><th>المعدل<br>/<?= num($sheet['scale']) ?></th><th>التقدير</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= $r['rank'] ?? '—' ?></td>
        <td class="text-start"><?= e($r['student']['full_name']) ?></td>
        <?php foreach ($sheet['plan'] as $s): ?><td><?= $fmt($r['detail'][(int) $s['id']]['avg'] ?? null) ?></td><?php endforeach; ?>
        <?php if ($sheet['primary']): ?><td><?= $r['avg'] === null ? '—' : $fmt($r['total']) ?></td><?php endif; ?>
        <td><?php if ($r['incomplete']): ?><span class="incomplete">ناقص</span><?php else: ?><b><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></b><?php endif; ?></td>
        <td><?= $r['incomplete'] ? '' : e(App\Models\Result::appreciation($r['avg'], $sheet['scale'], $sheet['primary'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (array_filter($rows, static fn($r) => $r['incomplete'])): ?><p class="small-text">«ناقص»: تنقصه درجة مادة أو أكثر؛ بلا رتبة ولا معدل حتى تكتمل درجاته.</p><?php endif; ?>
  <div class="signs"><div>المعلم / الأستاذ الرئيسي</div><div>المدير</div></div>
</div>
