<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'التلاميذ المتأخرون عن الدفع', 'docSub' => ($mode === 'all' ? 'المتأخرات ' : 'رسوم ') . $label . ' · ' . count($rows) . ' تلميذ · ' . date_ar(today())]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th>الرقم</th><th>التلميذ</th><th>القسم</th><th>الأشهر</th><th>المتبقي</th><th>الوكيل</th><th>الهاتف</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><td class="num"><?= e($r['school_number']) ?></td><td class="text-start"><?= e($r['full_name']) ?></td><td><?= e($r['class_name']) ?></td>
        <td><?= e($r['months_label']) ?></td><td class="num"><?= $r['remaining'] !== null ? money($r['remaining'], false) : '—' ?></td>
        <td><?= e($r['guardian_name'] ?: '—') ?></td><td class="num"><?= e($r['guardian_phone'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($totalRemaining > 0): ?><tfoot><tr><th colspan="5">المجموع</th><th class="num"><?= money($totalRemaining, false) ?></th><th colspan="2"></th></tr></tfoot><?php endif; ?>
  </table>
</div>
