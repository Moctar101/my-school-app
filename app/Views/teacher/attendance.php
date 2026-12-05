<div class="page-head">
  <div>
    <h1>غياب الحصة</h1>
    <p>الجميع «حاضر» افتراضياً؛ علّم الغائبين والمتأخرين ثم احفظ، وأرسل لأوليائهم رسالة واتساب.</p>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/teacher/attendance')) ?>">
  <select name="a" class="form-select" data-autosubmit aria-label="القسم والمادة">
    <?php foreach ($mine as $m): ?><option value="<?= (int) $m['id'] ?>"<?= selected($m['class_id'] . ':' . $m['subject_id'], ($class['id'] ?? '') . ':' . ($subject['id'] ?? '')) ?>><?= e($m['class_name'] . ' — ' . $m['subject_name']) ?></option><?php endforeach; ?>
  </select>
  <?php if ($class): ?>
  <input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e(today()) ?>" min="<?= e(date('Y-m-d', strtotime('-7 days'))) ?>" data-autosubmit aria-label="التاريخ">
  <select name="period" class="form-select" data-autosubmit aria-label="الحصة">
    <?php foreach ($periods as $p): ?><option<?= selected($p, $period) ?>><?= e($p) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
</form>

<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-easel', 'title' => 'لا إسنادات لك بعد', 'text' => 'يسند لك مدير المدرسة أقسامك ومواد كل قسم.']) ?>
<?php else: ?>

<?php if ($absentees): ?>
<section class="panel absentees mb-3">
  <h2 class="h6"><i class="bi bi-whatsapp"></i> إبلاغ الأولياء — <?= count($absentees) ?></h2>
  <ul class="list-unstyled mb-0">
    <?php foreach ($absentees as $ab): ?>
      <li>
        <span><?= e($ab['name']) ?> <span class="chip <?= $ab['status'] === 'late' ? 'chip-muted' : 'chip-bad' ?>"><?= $ab['status'] === 'late' ? 'متأخر' : 'غائب' ?></span></span>
        <?php if ($ab['wa']): ?>
          <a class="btn btn-sm btn-success" href="<?= e($ab['wa']) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> واتساب الولي</a>
        <?php else: ?>
          <span class="small text-muted">لا هاتف صالح للولي</span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => 'لا تلاميذ في هذا القسم']) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/teacher/attendance')) ?>" class="roll" data-roll>
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>">
  <input type="hidden" name="date" value="<?= e($date) ?>">
  <input type="hidden" name="period" value="<?= e($period) ?>">
  <div class="roll-head">
    <strong><?= e($class['name']) ?></strong> · <?= e($subject['name_ar']) ?> · <?= e(weekday_ar($date)) ?> <?= e(date_ar($date)) ?> · <?= e($period) ?>
    <?php if ($saved): ?><span class="chip chip-good">مسجّلة</span><?php endif; ?>
    <button type="button" class="btn btn-sm btn-light ms-auto" data-action="all-present">الكل حاضر</button>
  </div>
  <ul class="roll-list att-list">
    <?php foreach ($students as $i => $s): $sid = (int) $s['id']; $cur = $existing[$sid] ?? 'present'; ?>
      <li class="<?= $cur !== 'present' ? 'is-' . e($cur) : '' ?>">
        <span class="roll-num num"><?= $i + 1 ?></span>
        <span class="roll-name"><?= e($s['full_name']) ?></span>
        <?php if ($cur === 'excused'): ?>
          <span class="chip">غياب مبرر (الإدارة)</span><input type="hidden" name="status[<?= $sid ?>]" value="excused">
        <?php else: ?>
        <span class="radio-row" role="radiogroup" aria-label="حالة <?= e($s['full_name']) ?>">
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="p<?= $sid ?>" value="present"<?= checked($cur === 'present') ?>><label class="btn st-p" for="p<?= $sid ?>">حاضر</label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="a<?= $sid ?>" value="absent"<?= checked($cur === 'absent') ?>><label class="btn st-a" for="a<?= $sid ?>">غائب</label>
          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="l<?= $sid ?>" value="late"<?= checked($cur === 'late') ?>><label class="btn st-l" for="l<?= $sid ?>">متأخر</label>
        </span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sticky-bar">
    <span><b data-count="absent">0</b> غائب · <b data-count="late">0</b> متأخر — من <?= count($students) ?></span>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> حفظ الحصة</button>
  </div>
</form>
<?php endif; ?>
<?php endif; ?>
