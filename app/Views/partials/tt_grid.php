<?php
/**
 * شبكة أسبوعية للقراءة/الطباعة: الصفوف = الحصص، الأعمدة = الأيام.
 * $entries: من Timetable::entries، $by: 'class' (مادة + أستاذ) أو 'teacher' (قسم + مادة)، $current: الحصة الجارية (اختياري)
 */
use App\Models\Timetable;
$map = [];
foreach ($entries as $en) {
    $map[$en['day'] . '-' . $en['num']] = $en;
}
$current = $current ?? null;
?>
<table class="tt-grid">
  <thead><tr><th class="tt-time"></th><?php foreach ($days as $d): ?><th data-short="<?= e(Timetable::dayName($d, true)) ?>"><?= e(Timetable::dayName($d)) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($periods as $p): ?>
    <tr>
      <th class="tt-time"><b><?= e(__('tt.period_n', ['n' => $p['num']])) ?></b><small class="ltr"><?= e($p['start']) ?>–<?= e($p['end']) ?></small></th>
      <?php foreach ($days as $d): $en = $map[$d . '-' . $p['num']] ?? null;
        $isNow = $current && $current['num'] === $p['num'] && (int) date('N') === $d && $en && $en['class_id'] === $current['class_id']; ?>
        <td class="<?= $en ? 'tt-full' : 'tt-empty' ?><?= $isNow ? ' tt-now' : '' ?>">
          <?php if ($en): ?>
            <?php if ($by === 'teacher'): ?><b><?= e($en['class_name']) ?></b><small><?= e($en['subject']) ?></small>
            <?php else: ?><b><?= e($en['subject']) ?></b><small><?= e($en['teacher'] ?? '') ?></small><?php endif; ?>
          <?php endif; ?>
        </td>
      <?php endforeach; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
