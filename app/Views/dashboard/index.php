<?php
$u = user();
$isStaff = can([1, 2]);
$isFinance = can([1, 3]);
$hour = (int) date('G');
$greet = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
?>
<section class="today">
  <div>
    <p class="today-date"><?= e(weekday_ar($today)) ?>، <?= e(date_ar($today)) ?></p>
    <h1 class="today-title"><?= e($greet) ?>، <?= e(explode(' ', trim($u['full_name'] ?: $u['username']))[0]) ?></h1>
    <p class="today-sub">السنة الدراسية <?= e($year['name'] ?? '—') ?></p>
  </div>
  <div class="today-actions">
    <?php if ($isStaff): ?>
      <a href="<?= e(url('/attendance/roll')) ?>" class="btn <?= !empty($rollDone) ? 'btn-light' : 'btn-warning' ?>">
        <i class="bi bi-calendar2-check"></i> <?= !empty($rollDone) ? 'تعديل غياب اليوم' : 'سجّل غياب اليوم' ?>
      </a>
      <a href="<?= e(url('/students/create')) ?>" class="btn btn-light"><i class="bi bi-person-plus"></i> تلميذ جديد</a>
    <?php endif; ?>
    <?php if ($isFinance): ?>
      <a href="<?= e(url('/payments/create')) ?>" class="btn btn-light"><i class="bi bi-plus-circle"></i> تسجيل دفعة</a>
    <?php endif; ?>
  </div>
</section>

<?php if (!$year): ?>
  <div class="alert alert-warning">لا توجد سنة دراسية بعد. <a href="<?= e(url('/classes')) ?>">أضف السنة الدراسية والأقسام</a> للبدء.</div>
<?php endif; ?>

<div class="kpis">
  <?php if ($isStaff): ?>
    <a class="kpi" href="<?= e(url('/students')) ?>">
      <span class="kpi-label">التلاميذ النشطون</span>
      <span class="kpi-value"><?= num($students['total']) ?></span>
      <span class="kpi-foot"><?= num($students['male']) ?> ذكور · <?= num($students['female']) ?> إناث</span>
    </a>
    <a class="kpi <?= $absentToday > 0 ? 'kpi-alert' : '' ?>" href="<?= e(url('/attendance', ['from' => $today, 'to' => $today])) ?>">
      <span class="kpi-label">الغائبون اليوم</span>
      <span class="kpi-value"><?= num($absentToday) ?></span>
      <span class="kpi-foot"><?= $students['total'] ? num(100 - $absentToday / max(1, $students['total']) * 100, 0) . '% نسبة الحضور' : '—' ?></span>
    </a>
  <?php endif; ?>
  <?php if ($isFinance): ?>
    <a class="kpi kpi-good" href="<?= e(url('/payments/journal')) ?>">
      <span class="kpi-label">مداخيل هذا الشهر</span>
      <span class="kpi-value"><?= money($incomeMonth, false) ?> <small>أوقية</small></span>
      <span class="kpi-foot">المصاريف والرواتب: <?= money($expensesMonth, false) ?></span>
    </a>
    <a class="kpi <?= $unpaidCount > 0 ? 'kpi-warn' : '' ?>" href="<?= e(url('/payments/unpaid')) ?>">
      <span class="kpi-label">لم يدفعوا <?= e(month_name((int) substr($currentPeriod, 5, 2))) ?></span>
      <span class="kpi-value"><?= num($unpaidCount) ?></span>
      <span class="kpi-foot">اعرض القائمة وأرقام الأولياء</span>
    </a>
  <?php endif; ?>
  <?php if ($isStaff && !$isFinance): ?>
    <a class="kpi" href="<?= e(url('/employees')) ?>">
      <span class="kpi-label">الموظفون النشطون</span>
      <span class="kpi-value"><?= num($employees) ?></span>
      <span class="kpi-foot">إدارة الموظفين</span>
    </a>
  <?php endif; ?>
</div>

<div class="counts-strip" aria-label="بنية المدرسة">
  <a href="<?= e(url(can([1]) ? '/teachers' : (can([2]) ? '/employees' : '/'))) ?>"><i class="bi bi-easel" aria-hidden="true"></i><b class="num"><?= num($counts['teachers']) ?></b><span>أستاذ<?= $counts['accounts'] ? ' · <span class="num">' . num($counts['accounts']) . '</span> بحساب' : '' ?></span></a>
  <a href="<?= e(url($isStaff ? '/classes' : '/')) ?>"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><b class="num"><?= num($counts['classes']) ?></b><span>قسم</span></a>
  <a href="<?= e(url($isStaff ? '/subjects' : '/')) ?>"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><b class="num"><?= num($counts['subjects']) ?></b><span>مادة</span></a>
</div>

<div class="grid-2">
  <?php if ($isFinance && !empty($chart)): ?>
  <section class="panel">
    <header class="panel-head">
      <h2>المداخيل والمصاريف خلال السنة</h2>
      <a href="<?= e(url('/reports/finance')) ?>" class="small">التقرير المالي</a>
    </header>
    <div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="مقارنة شهرية بين المداخيل والمصاريف"></div>
  </section>
  <?php endif; ?>

  <?php if ($isStaff): ?>
  <section class="panel">
    <header class="panel-head">
      <h2>الأقسام اليوم</h2>
      <a href="<?= e(url('/classes')) ?>" class="small">إدارة الأقسام</a>
    </header>
    <?php if (!$classes): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => 'لا توجد أقسام في هذه السنة', 'actionUrl' => url('/classes'), 'actionLabel' => 'إضافة قسم']) ?>
    <?php else: ?>
    <ul class="class-list">
      <?php foreach ($classes as $c):
        $n = (int) $c['students_count'];
        $pct = $n ? round(($n - $c['absent']) / $n * 100) : 0; ?>
        <li>
          <a href="<?= e(url('/students', ['class_id' => $c['id']])) ?>">
            <span class="class-name"><?= e($c['name']) ?></span>
            <span class="class-meta"><?= num($n) ?> تلميذ<?php if ($c['absent']): ?> · <b class="text-danger"><?= num($c['absent']) ?> غائب</b><?php endif; ?></span>
            <span class="meter" data-value="<?= (int) $pct ?>" aria-label="نسبة الحضور <?= (int) $pct ?>%"><span></span></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($isFinance): ?>
  <section class="panel">
    <header class="panel-head">
      <h2>آخر الدفعات</h2>
      <a href="<?= e(url('/payments/journal')) ?>" class="small">السجل الكامل</a>
    </header>
    <?php if (empty($recentPayments)): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-receipt', 'title' => 'لم تُسجَّل أي دفعة بعد', 'actionUrl' => url('/payments/create'), 'actionLabel' => 'تسجيل دفعة']) ?>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($recentPayments as $p): ?>
          <li>
            <span class="avatar sm"><?= e(initials($p['full_name'])) ?></span>
            <span class="feed-main"><strong><?= e($p['full_name']) ?></strong><small><?= e($p['class_name']) ?> · <?= e($p['fee_type'] === 'monthly' ? month_name((int) substr((string) $p['period'], 5, 2)) : App\Models\Fee::typeLabel($p['fee_type'])) ?></small></span>
            <span class="feed-amount"><?= money($p['amount'], false) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
