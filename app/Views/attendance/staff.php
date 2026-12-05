<?php $roles = ['teacher' => 'مدرس', 'admin' => 'إداري', 'accountant' => 'محاسب', 'staff' => 'عامل', 'other' => 'أخرى']; ?>
<div class="page-head">
  <div><h1>حضور الموظفين والمعلمين</h1><p>الجميع «حاضر» افتراضياً. ملخص الشهر يظهر بجانب كل اسم.</p></div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/attendance/staff', ['month' => $month, 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> تقرير الشهر</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/attendance/staff')) ?>">
  <label class="date-field"><span>اليوم</span><input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" data-autosubmit></label>
  <label class="date-field"><span>ملخص شهر</span><input type="month" name="month" class="form-control" value="<?= e($month) ?>" data-autosubmit></label>
</form>
<?php if (!$employees): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => 'لا موظفين نشطين', 'actionUrl' => url('/employees'), 'actionLabel' => 'إضافة الموظفين']) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/attendance/staff')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="roll-head"><strong><?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?></strong>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present">الكل حاضر</button></div>
  <ul class="roll-list att-list">
    <?php foreach ($employees as $i => $e):
      $id = (int) $e['id']; $cur = $existing[$id]['status'] ?? 'present'; $sum = $summary[$id] ?? []; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($e['full_name']) ?> <small class="text-body-secondary">· <?= e($roles[$e['role']] ?? $e['role']) ?>
          <?php if ($sum): ?> · هذا الشهر: <?= (int) ($sum['absent'] ?? 0) ?> غ، <?= (int) ($sum['excused'] ?? 0) ?> م، <?= (int) ($sum['late'] ?? 0) ?> ت<?php endif; ?></small></span>
        <span class="radio-row">
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sp<?= $id ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="sp<?= $id ?>">حاضر</label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sa<?= $id ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="sa<?= $id ?>">غائب</label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="se<?= $id ?>" value="excused"<?= checked($cur === 'excused') ?>><label class="btn st-e" for="se<?= $id ?>">مبرر</label>
          <input type="radio" class="btn-check" name="status[<?= $id ?>]" id="sl<?= $id ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="sl<?= $id ?>">متأخر</label>
        </span>
        <input class="form-control form-control-sm roll-note" name="note[<?= $id ?>]" maxlength="255" placeholder="ملاحظة" value="<?= e($existing[$id]['note'] ?? '') ?>">
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sticky-bar">
    <span><b data-count="absent">0</b> غائب · <b data-count="excused">0</b> مبرر · <b data-count="late">0</b> متأخر</span>
    <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> حفظ</button>
  </div>
</form>
<?php endif; ?>
