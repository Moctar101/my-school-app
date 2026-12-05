<?php
/** تبويبات صفحات جدول الحصص */
$tabs = [
    '/timetable' => ['bi-grid-3x3', 'tt.tab.edit'], '/timetable/generate' => ['bi-magic', 'tt.tab.generate'],
    '/timetable/hours' => ['bi-hourglass-split', 'tt.tab.hours'], '/timetable/availability' => ['bi-person-x', 'tt.tab.availability'],
    '/timetable/setup' => ['bi-clock', 'tt.tab.setup'],
];
$cur = current_path();
?>
<nav class="nav nav-tabs mb-3" aria-label="<?= e(__('tt.title')) ?>">
  <?php foreach ($tabs as $href => [$icon, $label]): ?>
    <a class="nav-link<?= $cur === $href ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $cur === $href ? ' aria-current="page"' : '' ?>><i class="bi <?= e($icon) ?>"></i> <?= e(__($label)) ?></a>
  <?php endforeach; ?>
</nav>
