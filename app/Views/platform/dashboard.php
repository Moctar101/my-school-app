<section class="today">
  <div>
    <p class="today-date"><?= e(weekday_ar(today())) ?>، <?= e(date_ar(today())) ?></p>
    <h1 class="today-title">لوحة المنصة</h1>
    <p class="today-sub"><?= num($total) ?> مدرسة · <?= num($students) ?> تلميذ · <?= num($users) ?> مستخدم نشط</p>
  </div>
  <div class="today-actions">
    <?php if ($byState['pending']): ?>
    <a href="<?= e(url('/platform/schools', ['state' => 'pending'])) ?>" class="btn <?= $byState['pending'] ? 'btn-warning' : 'btn-light' ?>"><i class="bi bi-hourglass-split"></i> طلبات التفعيل (<?= (int) $byState['pending'] ?>)</a><?php endif; ?>
    <a href="<?= e(url('/platform/settings')) ?>" class="btn btn-light"><i class="bi bi-sliders"></i> الإعدادات</a>
  </div>
</section>

<?php if ($maintenance): ?>
  <div class="alert alert-warning"><i class="bi bi-tools"></i> وضع الصيانة مفعّل: لا يدخل إلا المالك وحسابات الاختبار. <a href="<?= e(url('/platform/settings')) ?>">إيقافه</a></div>
<?php endif; ?>

<div class="kpis">
  <a class="kpi kpi-good" href="<?= e(url('/platform/schools', ['state' => 'active'])) ?>"><span class="kpi-label">مدارس مفعّلة</span><span class="kpi-value"><?= num($byState['active']) ?></span><span class="kpi-foot">نشطة اليوم: <?= num($activeToday) ?></span></a>
  <a class="kpi <?= $byState['expired'] + $byState['readonly'] ? 'kpi-alert' : '' ?>" href="<?= e(url('/platform/schools', ['state' => 'expired'])) ?>"><span class="kpi-label">اشتراكات منتهية</span><span class="kpi-value"><?= num($byState['expired'] + $byState['readonly']) ?></span><span class="kpi-foot">منها قراءة فقط: <?= num($byState['readonly']) ?> · موقوفة: <?= num($byState['suspended']) ?></span></a>
  <a class="kpi" href="<?= e(url('/platform/subscriptions')) ?>"><span class="kpi-label">إيرادات هذا الشهر</span><span class="kpi-value"><?= money($revenueMonth, false) ?></span><span class="kpi-foot">منذ بداية السنة: <?= money($revenueYear, false) ?></span></a>
  <a class="kpi <?= $errors24h ? 'kpi-alert' : '' ?>" href="<?= e(url('/platform/logs')) ?>"><span class="kpi-label">أخطاء آخر 24 ساعة</span><span class="kpi-value"><?= num($errors24h) ?></span><span class="kpi-foot">محاولات دخول فاشلة: <?= num($failed24h) ?></span></a>
</div>

<div class="grid-2">
  <section class="panel">
    <header class="panel-head"><h2>تسجيلات جديدة</h2><a class="small" href="<?= e(url('/platform/schools')) ?>">الكل</a></header>
    <?php if (!$pending): ?><p class="text-body-secondary mb-0">لا تسجيلات خلال 14 يوماً.</p><?php else: ?>
      <ul class="feed">
        <?php foreach (array_slice($pending, 0, 8) as $s): ?>
          <li>
            <span class="avatar sm"><?= e(initials($s['name'])) ?></span>
            <span class="feed-main"><a href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><strong><?= e($s['name']) ?></strong></a><small><?= e($s['city']) ?> · <?= e(App\Models\Curriculum::STAGES[$s['stage']] ?? '') ?> · <?= e(date_ar($s['created_at'])) ?></small></span>
            <?php if ($s['status'] === 'active'): ?>
              <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/suspend')) ?>" data-confirm="إيقاف «<?= e($s['name']) ?>»؟"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">إيقاف</button></form>
            <?php elseif ($s['status'] !== 'suspended'): ?>
              <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/activate')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary">تفعيل</button></form>
            <?php else: ?><span class="chip chip-muted">موقوفة</span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <header class="panel-head"><h2>تنتهي خلال 14 يوماً</h2></header>
    <?php if (!$expiring): ?><p class="text-body-secondary mb-0">لا اشتراكات قريبة الانتهاء.</p><?php else: ?>
      <ul class="feed">
        <?php foreach ($expiring as $s): ?>
          <li>
            <span class="avatar sm"><?= e(initials($s['name'])) ?></span>
            <span class="feed-main"><a href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><strong><?= e($s['name']) ?></strong></a><small><?= e($s['phone']) ?></small></span>
            <span class="chip <?= $s['days_left'] <= 3 ? 'chip-bad' : '' ?>"><?= (int) $s['days_left'] ?> يوم</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <header class="panel-head"><h2>تسجيلات المدارس (12 شهراً)</h2></header>
    <div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="عدد المدارس المسجلة شهرياً"></div>
  </section>
</div>
