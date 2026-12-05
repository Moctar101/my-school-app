<div class="sheet">
  <?php App\Core\View::partial('print_header', [
      'docTitle' => 'لائحة التلاميذ' . ($class ? ' — ' . $class['name'] : ''),
      'docSub' => 'السنة الدراسية ' . (App\Models\SchoolYear::current()['name'] ?? '') . ' · ' . count($students) . ' تلميذ · ' . date_ar(today()),
  ]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th>الرقم المدرسي</th><th>الاسم الكامل</th><th>الجنس</th><th>تاريخ الميلاد</th><?php if (!$class): ?><th>القسم</th><?php endif; ?><th>هاتف ولي الأمر</th></tr></thead>
    <tbody>
    <?php foreach ($students as $i => $s): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td class="num"><?= e($s['school_number']) ?></td>
        <td class="text-start"><?= e($s['full_name']) ?></td>
        <td><?= e(gender_label($s['gender'])) ?></td>
        <td class="num"><?= e($s['birth_date'] ?: '—') ?></td>
        <?php if (!$class): ?><td><?= e($s['class_name']) ?></td><?php endif; ?>
        <td class="num"><?= e(primary_guardian($s)['phone'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php
    $m = count(array_filter($students, static fn($s) => $s['gender'] === 'male'));
  ?>
  <p class="doc-summary">المجموع: <?= count($students) ?> · ذكور: <?= $m ?> · إناث: <?= count($students) - $m ?></p>
  <div class="signs"><div>توقيع المدير</div><div>توقيع المراقب</div></div>
</div>
