<div class="sheet">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'التلاميذ المتأخرون عن الدفع', 'docSub' => 'رسوم ' . $label . ' · ' . count($rows) . ' تلميذ · ' . date_ar(today())]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th>الرقم</th><th>التلميذ</th><th>القسم</th><th>الوكيل</th><th>الهاتف</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><td class="num"><?= e($r['school_number']) ?></td><td class="text-start"><?= e($r['full_name']) ?></td><td><?= e($r['class_name']) ?></td><td><?= e($r['guardian_name'] ?: '—') ?></td><td class="num"><?= e($r['guardian_phone'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
