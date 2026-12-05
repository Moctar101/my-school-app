<?php
$canEdit = can([1, 2]);
$exportQ = array_filter(['class_id' => $f['class_id'] ?: null, 'status' => $f['status'], 'gender' => $f['gender'], 'q' => $f['q']]);
?>
<div class="page-head">
  <div>
    <h1>التلاميذ</h1>
    <p><?= num($pg->total) ?> تلميذ<?= $f['class_id'] && isset($classes) ? ' في القسم المختار' : '' ?></p>
  </div>
  <div class="page-actions">
    <?php if ($canEdit): ?>
      <a href="<?= e(url('/students/print', $exportQ)) ?>" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> طباعة اللائحة</span></a>
      <?php if (can([1])): ?>
        <a href="<?= e(url('/students/export', $exportQ)) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
      <?php endif; ?>
      <a href="<?= e(url('/students/import')) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-arrow-up"></i><span class="d-none d-sm-inline"> استيراد من Excel</span></a>
      <a href="<?= e(url('/students/create', ['class_id' => $f['class_id'] ?: null])) ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> إضافة تلميذ</a>
    <?php endif; ?>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/students')) ?>" role="search">
  <div class="filter-search">
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="ابحث بالاسم أو الرقم المدرسي أو الوطني أو هاتف ولي الأمر" aria-label="بحث">
  </div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach ($classes as $c): ?>
      <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?> (<?= (int) $c['students_count'] ?>)</option>
    <?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="الحالة">
    <option value="active"<?= selected('active', $f['status']) ?>>المسجلون هذه السنة</option>
    <option value="archived"<?= selected('archived', $f['status']) ?>>المؤرشفون</option>
  </select>
  <select name="gender" class="form-select" data-autosubmit aria-label="الجنس">
    <option value="">الجنسان</option>
    <option value="male"<?= selected('male', $f['gender']) ?>>ذكور</option>
    <option value="female"<?= selected('female', $f['gender']) ?>>إناث</option>
  </select>
  <button class="btn btn-secondary" type="submit">بحث</button>
</form>

<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', [
      'icon' => 'bi-people', 'title' => $f['q'] !== '' ? 'لا نتائج لهذا البحث' : 'لا يوجد تلاميذ هنا بعد',
      'text' => $f['q'] !== '' ? 'جرّب كلمة أخرى أو امسح عوامل التصفية.' : 'ابدأ بإضافة أول تلميذ لهذا القسم.',
      'actionUrl' => $canEdit && $f['q'] === '' ? url('/students/create', ['class_id' => $f['class_id'] ?: null]) : null, 'actionLabel' => 'إضافة تلميذ',
  ]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-hover align-middle mb-0 table-cards">
    <thead>
      <tr><th>التلميذ</th><th>الرقم المدرسي</th><th>القسم</th><th>ولي الأمر</th><th class="text-end">إجراءات</th></tr>
    </thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td data-label="التلميذ">
          <a class="person" href="<?= e(url('/students/' . $s['id'])) ?>">
            <?php if ($s['photo']): ?>
              <img class="avatar" src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="" loading="lazy" width="36" height="36">
            <?php else: ?>
              <span class="avatar <?= $s['gender'] === 'female' ? 'f' : '' ?>"><?= e(initials($s['full_name'])) ?></span>
            <?php endif; ?>
            <span><strong><?= e($s['full_name']) ?></strong><small><?= e(gender_label($s['gender'])) ?><?= $s['archived_at'] ? ' · مؤرشف' : '' ?></small></span>
          </a>
        </td>
        <td data-label="الرقم المدرسي" class="num"><?= e($s['school_number']) ?></td>
        <td data-label="القسم"><?= e($s['class_name'] ?? '—') ?></td>
        <td data-label="ولي الأمر"><?php $g = primary_guardian($s); ?>
          <?= e($g['name'] ?: '—') ?>
          <?php if ($g['phone']): ?><a class="d-block small num" href="tel:<?= e($g['phone']) ?>"><?= e($g['phone']) ?></a><?php endif; ?>
        </td>
        <td class="text-end actions">
          <a class="btn btn-sm btn-light" href="<?= e(url('/students/' . $s['id'])) ?>" title="الملف"><i class="bi bi-person-vcard"></i><span class="d-md-none"> الملف</span></a>
          <?php if ($canEdit): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('/students/' . $s['id'] . '/edit')) ?>" title="تعديل"><i class="bi bi-pencil"></i><span class="d-md-none"> تعديل</span></a>
          <?php endif; ?>
          <?php if (can([1, 3])): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('/payments/create', ['student_id' => $s['id']])) ?>" title="تسجيل دفعة"><i class="bi bi-cash-coin"></i><span class="d-md-none"> دفعة</span></a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
