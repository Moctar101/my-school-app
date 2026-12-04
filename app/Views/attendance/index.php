<?php
$q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'class_id' => $f['class_id'] ?: null, 'q' => $f['q'], 'status' => $f['status']]);
$labels = App\Controllers\AttendanceController::STATUSES;
$chip = ['absent' => 'chip-bad', 'excused' => '', 'late' => 'chip-muted'];
?>
<div class="page-head">
  <div>
    <h1>سجل غياب التلاميذ</h1>
    <p>من <?= e(date_ar($f['from'])) ?> إلى <?= e(date_ar($f['to'])) ?> · <?= num($counts['absent'] ?? 0) ?> غياب، <?= num($counts['excused'] ?? 0) ?> مبرر، <?= num($counts['late'] ?? 0) ?> تأخر</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance/export', $q)) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
    <a class="btn btn-primary" href="<?= e(url('/attendance/roll')) ?>"><i class="bi bi-calendar2-check"></i> تسجيل الغياب</a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/attendance')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="اسم التلميذ أو رقمه" aria-label="بحث"></div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="النوع">
    <option value="">كل الأنواع</option>
    <?php foreach ($labels as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['status']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span>من</span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span>إلى</span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary">عرض</button>
</form>

<div class="grid-main-side">
  <section>
    <?php if (!$records): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-calendar2-check', 'title' => 'لا غياب في هذه الفترة']) ?>
    <?php else: ?>
    <div class="panel p-0">
      <table class="table align-middle mb-0 table-cards">
        <thead><tr><th>التاريخ</th><th>التلميذ</th><th>الفترة / الحصة</th><th>النوع</th><th>ملاحظة</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($records as $r): ?>
          <tr>
            <td data-label="التاريخ" class="text-nowrap"><?= e(weekday_ar($r['date'])) ?> <span class="num"><?= e($r['date']) ?></span></td>
            <td data-label="التلميذ"><a href="<?= e(url('/students/' . $r['student_id'])) ?>"><?= e($r['full_name']) ?></a><small class="d-block text-body-secondary"><?= e($r['class_name']) ?></small>
              <?php if ($r['guardian_phone']): ?><a class="small num" href="tel:<?= e($r['guardian_phone']) ?>"><i class="bi bi-telephone"></i> <?= e($r['guardian_phone']) ?></a><?php endif; ?>
              <?php if ($r['status'] !== 'excused' && ($wa = wa_link($r['guardian_phone'], fill_template((string) setting('wa_absence', ''), ['guardian' => $r['guardian_name'] ?? '', 'student' => $r['full_name'], 'class' => $r['class_name'], 'date' => weekday_ar($r['date']) . ' ' . $r['date'] . ($r['status'] === 'late' ? ' (تأخر)' : ''), 'school' => setting('school_name', '')])))): ?>
                <a class="small text-success ms-1" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="إشعار الوكيل عبر واتساب"><i class="bi bi-whatsapp"></i> إشعار</a><?php endif; ?></td>
            <td data-label="الفترة"><?= e($r['period']) ?><?= $r['subject_name'] ? ' · ' . e($r['subject_name']) : '' ?></td>
            <td data-label="النوع"><span class="chip <?= e($chip[$r['status']] ?? '') ?>"><?= e($labels[$r['status']] ?? $r['status']) ?></span></td>
            <td data-label="ملاحظة"><?= e($r['note'] ?: '—') ?></td>
            <td class="text-end actions">
              <form method="post" action="<?= e(url('/attendance/' . $r['id'] . '/delete')) ?>" data-confirm="حذف هذا السجل؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
    <?php endif; ?>
  </section>
  <aside class="panel">
    <h2 class="h6 fw-bold">الأكثر غياباً في الفترة</h2>
    <?php if (!$top): ?><p class="small text-body-secondary mb-0">لا بيانات.</p><?php else: ?>
    <ol class="rank-list">
      <?php foreach ($top as $t): ?>
        <li><a href="<?= e(url('/students/' . $t['id'])) ?>"><?= e($t['full_name']) ?></a><small><?= e($t['class_name']) ?></small><b class="num"><?= (int) $t['n'] ?></b></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </aside>
</div>
