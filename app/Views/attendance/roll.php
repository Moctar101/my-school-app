<?php $statusLabels = App\Controllers\AttendanceController::STATUSES; ?>
<div class="page-head">
  <div>
    <h1>تسجيل غياب التلاميذ</h1>
    <p>الجميع «حاضر» افتراضياً؛ غيّر حالة الغائبين والمتأخرين فقط ثم احفظ.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance/report', ['class_id' => $class['id'] ?? null])) ?>"><i class="bi bi-calendar3"></i><span class="d-none d-sm-inline"> التقرير الشهري</span></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance')) ?>"><i class="bi bi-list-ul"></i><span class="d-none d-sm-inline"> السجل</span></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/attendance/roll')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?> (<?= (int) $c['students_count'] ?>)</option><?php endforeach; ?>
  </select>
  <input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" data-autosubmit aria-label="التاريخ">
  <select name="period" class="form-select" data-autosubmit aria-label="<?= $secondary ? 'الحصة' : 'الفترة' ?>">
    <?php foreach ($periods as $p): ?><option<?= selected($p, $period) ?>><?= e($p) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$classes || !$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => 'لا أقسام في السنة الدراسية الحالية',
      'text' => 'أنشئ الأقسام أو اختر السنة الحالية من صفحة الأقسام والسنوات.', 'actionUrl' => url('/classes'), 'actionLabel' => 'الأقسام والسنوات']) ?>
<?php elseif (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => 'لا تلاميذ نشطون في هذا القسم',
      'text' => $inactive ? "في القسم {$inactive} تلميذ لكن حالتهم مؤرشفة. استرجعهم من «التلاميذ ← المؤرشفون»." : 'أضف التلاميذ إلى هذا القسم أولاً.',
      'actionUrl' => url('/students', ['class_id' => $class['id'], 'status' => '']), 'actionLabel' => 'تلاميذ القسم']) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/attendance/roll')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <input type="hidden" name="period" value="<?= e($period) ?>">

  <div class="roll-head">
    <strong><?= e($class['name']) ?></strong> · <?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?> · <?= e($period) ?>
    <?php if ($secondary && $period !== 'اليوم كاملاً'): ?>
      <select name="subject_id" class="form-select form-select-sm w-auto" aria-label="مادة الحصة">
        <option value="">مادة الحصة (اختياري)</option>
        <?php foreach ($plan as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $subjectId) ?>><?= e($s['name_ar']) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present">الكل حاضر</button>
  </div>

  <ul class="roll-list att-list">
    <?php foreach ($students as $i => $s):
      $cur = $existing[(int) $s['id']]['status'] ?? 'present';
      $sid = (int) $s['id']; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($s['full_name']) ?></span>
        <span class="radio-row" role="radiogroup" aria-label="حالة <?= e($s['full_name']) ?>">
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="p<?= $sid ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="p<?= $sid ?>">حاضر</label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="a<?= $sid ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="a<?= $sid ?>">غائب</label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="e<?= $sid ?>" value="excused"<?= checked($cur === 'excused') ?>><label class="btn st-e" for="e<?= $sid ?>">مبرر</label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="l<?= $sid ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="l<?= $sid ?>">متأخر</label>
        </span>
        <input class="form-control form-control-sm roll-note" name="note[<?= $sid ?>]" maxlength="255" placeholder="السبب / ملاحظة (اختياري)" value="<?= e($existing[$sid]['note'] ?? '') ?>">
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="sticky-bar">
    <span><b data-count="absent">0</b> غائب · <b data-count="excused">0</b> مبرر · <b data-count="late">0</b> متأخر — من <?= count($students) ?></span>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> حفظ</button>
  </div>
</form>
<?php endif; ?>
