<?php
$labels = App\Controllers\AttendanceController::STATUSES;
$count = array_count_values(array_column($rows, 'status'));
?>
<div class="receipt">
  <?php App\Core\View::partial('print_header', ['docTitle' => 'إشعار غياب', 'docSub' => month_name((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]) ?>
  <p>السيد(ة) <?= e(primary_guardian($student)['name'] ?: 'ولي أمر التلميذ') ?> المحترم(ة)،</p>
  <p>نحيطكم علماً بأن ابنكم/ابنتكم <strong><?= e($student['full_name']) ?></strong> (القسم: <?= e($student['class_name']) ?>، الرقم <?= e($student['school_number']) ?>)
    سُجّل عليه خلال هذا الشهر: <strong><?= (int) ($count['absent'] ?? 0) ?></strong> غياب غير مبرر، <strong><?= (int) ($count['excused'] ?? 0) ?></strong> غياب مبرر، و<strong><?= (int) ($count['late'] ?? 0) ?></strong> تأخر.</p>
  <table class="doc-table">
    <thead><tr><th>التاريخ</th><th>اليوم</th><th>الفترة / الحصة</th><th>النوع</th><th>ملاحظة</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="num"><?= e($r['date']) ?></td><td><?= e(weekday_ar($r['date'])) ?></td><td><?= e($r['period']) ?><?= $r['subject_name'] ? ' (' . e($r['subject_name']) . ')' : '' ?></td><td><?= e($labels[$r['status']] ?? $r['status']) ?></td><td><?= e($r['note'] ?: '—') ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <p>نرجو منكم متابعة مواظبة التلميذ والتواصل مع الإدارة عند الحاجة.</p>
  <div class="signs"><div>ختم وتوقيع الإدارة</div><div>اطلاع وتوقيع الولي</div></div>
</div>
