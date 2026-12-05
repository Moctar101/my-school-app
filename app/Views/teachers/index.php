<div class="page-head">
  <div>
    <h1>الأساتذة والإسناد</h1>
    <p>أسند كل مادة في القسم لأستاذها. يرى الأستاذ أقسامه ومواده فقط: غياب الحصة وإدخال الدرجات، بلا مالية ولا بيانات أولياء.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/users')) ?>"><i class="bi bi-person-plus"></i> حسابات الأساتذة</a>
  </div>
</div>

<section class="panel mb-3">
  <h2 class="h6"><i class="bi bi-lock"></i> آجال قفل النقاط</h2>
  <p class="small text-muted">بعد هذا التاريخ لا يعدّل الأستاذ نقاط الفصل إلا بإذن منك. المدير والمراقب غير معنيين بالقفل. اترك الخانة فارغة لإبقاء الفصل مفتوحاً.</p>
  <form method="post" action="<?= e(url('/teachers/locks')) ?>" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <input type="hidden" name="class_id" value="<?= (int) ($class['id'] ?? 0) ?>">
    <?php foreach ($terms as $t => $tl): ?>
      <div class="col-6 col-md-3">
        <label class="form-label small" for="lock<?= (int) $t ?>">الفصل <?= e($tl) ?>
          <?php if ($locks[$t] && today() > $locks[$t]): ?><span class="chip chip-muted"><i class="bi bi-lock-fill"></i> مقفل</span><?php endif; ?></label>
        <input type="date" class="form-control" id="lock<?= (int) $t ?>" name="lock[<?= (int) $t ?>]" value="<?= e($locks[$t] ?? '') ?>">
      </div>
    <?php endforeach; ?>
    <div class="col-6 col-md-3"><button class="btn btn-primary w-100">حفظ الآجال</button></div>
  </form>
</section>

<?php if (!$teachers): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => 'لا أساتذة', 'text' => 'أضف الأساتذة في «الموظفون» بوظيفة «مدرس»، ثم أنشئ لكل منهم حساباً بدور «أستاذ».',
      'actionUrl' => url('/employees'), 'actionLabel' => 'الموظفون']) ?>
<?php else: ?>

<form class="filters" method="get" action="<?= e(url('/teachers')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if ($class): ?>
<form method="post" action="<?= e(url('/teachers/assign')) ?>" class="panel p-0 mb-3">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>المادة</th><th>الأستاذ</th><th>الإذن بعد القفل</th></tr></thead>
    <tbody>
    <?php foreach ($plan as $s): $a = $current[(int) $s['id']] ?? null; ?>
      <tr>
        <td data-label="المادة"><strong><?= e($s['name_ar']) ?></strong></td>
        <td data-label="الأستاذ">
          <select class="form-select form-select-sm" name="teacher[<?= (int) $s['id'] ?>]" aria-label="أستاذ <?= e($s['name_ar']) ?>">
            <option value="">— بلا أستاذ —</option>
            <?php foreach ($teachers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $a['employee_id'] ?? '') ?>><?= e($t['full_name']) ?><?= $t['username'] ? '' : ' (بلا حساب)' ?></option><?php endforeach; ?>
          </select>
        </td>
        <td data-label="الإذن">
          <?php if ($a): $open = App\Models\Teacher::unlocked($a); ?>
            <?php if ($open): ?><span class="chip chip-good">مسموح حتى <?= e(date_ar($a['unlocked_until'], true)) ?></span><?php endif; ?>
            <span class="d-inline-flex gap-1">
              <select class="form-select form-select-sm w-auto" name="hours" form="unlock<?= (int) $a['id'] ?>" aria-label="مدة الإذن">
                <?php foreach ($hours as $h): ?><option value="<?= (int) $h ?>"><?= $h < 168 ? (int) $h . ' ساعة' : 'أسبوع' ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-primary" form="unlock<?= (int) $a['id'] ?>"><i class="bi bi-unlock"></i> اسمح</button>
              <?php if ($open): ?><button class="btn btn-sm btn-light" form="relock<?= (int) $a['id'] ?>"><i class="bi bi-lock"></i> اسحب</button><?php endif; ?>
            </span>
          <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="sticky-bar"><span><?= count($current) ?> / <?= count($plan) ?> مادة مسندة</span><button class="btn btn-primary">حفظ الإسناد</button></div>
</form>
<?php foreach ($current as $a): ?>
  <form id="unlock<?= (int) $a['id'] ?>" method="post" action="<?= e(url('/teachers/assignments/' . $a['id'] . '/unlock')) ?>" hidden><?= csrf_field() ?></form>
  <form id="relock<?= (int) $a['id'] ?>" method="post" action="<?= e(url('/teachers/assignments/' . $a['id'] . '/unlock')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="hours" value="0"></form>
<?php endforeach; ?>
<?php endif; ?>

<section class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الأستاذ</th><th>التخصص</th><th>الحساب</th><th>الإسناد</th></tr></thead>
    <tbody>
    <?php foreach ($teachers as $t): $l = $load[(int) $t['id']] ?? null; ?>
      <tr>
        <td data-label="الأستاذ"><strong><?= e($t['full_name']) ?></strong></td>
        <td data-label="التخصص"><?= e($t['specialty'] ?: '—') ?></td>
        <td data-label="الحساب"><?= $t['username'] ? '<span class="num ltr">' . e($t['username']) . '</span>' : '<span class="chip chip-muted">بلا حساب</span>' ?></td>
        <td data-label="الإسناد"><?= $l ? '<span class="num">' . (int) $l['n'] . '</span> مادة في <span class="num">' . (int) $l['classes'] . '</span> قسم' : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
