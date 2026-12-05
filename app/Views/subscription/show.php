<?php
$labels = ['active' => 'مفعّل', 'readonly' => 'منتهٍ — قراءة وتصدير فقط', 'pending' => 'قيد المراجعة', 'suspended' => 'موقوف', 'expired' => 'منتهٍ — مقفل'];
?>
<div class="page-head"><div><h1>اشتراك المدرسة</h1><p><?= e($school['name']) ?></p></div></div>
<div class="kpis">
  <div class="kpi"><span class="kpi-label">الحالة</span><span class="kpi-value"><span class="status-dot st-<?= e($state) ?>"></span><?= e($labels[$state] ?? $state) ?></span></div>
  <div class="kpi"><span class="kpi-label">صالح حتى</span><span class="kpi-value num"><?= $until === null ? 'معفى' : e($until) ?></span>
    <?php if ($daysLeft !== null): ?><span class="kpi-foot"><?= $daysLeft >= 0 ? 'متبقٍ ' . (int) $daysLeft . ' يوم' : 'انتهى منذ ' . abs((int) $daysLeft) . ' يوم' ?></span><?php endif; ?></div>
  <?php if ($school['trial_ends'] && !$school['paid_until']): ?>
    <div class="kpi kpi-warn"><span class="kpi-label">الفترة التجريبية</span><span class="kpi-value num"><?= e($school['trial_ends']) ?></span></div>
  <?php endif; ?>
</div>
<div class="grid-2 align-start">
  <section class="panel">
    <h2 class="h6 fw-bold">طريقة التجديد</h2>
    <?php if ($price): ?><p><?= nl2br(e($price)) ?></p><?php endif; ?>
    <p class="mb-2">تواصل مع إدارة المنصة لتجديد الاشتراك، ويُفعَّل فور تأكيد الدفع:</p>
    <?php if ($phone): ?><p class="mb-1"><a class="num" href="tel:<?= e($phone) ?>"><i class="bi bi-telephone"></i> <?= e($phone) ?></a></p><?php endif; ?>
    <?php if ($whatsapp): ?><p class="mb-0"><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $whatsapp)) ?>" rel="noopener"><i class="bi bi-whatsapp"></i> مراسلة عبر واتساب</a></p><?php endif; ?>
  </section>
  <section class="panel p-0">
    <h2 class="h6 fw-bold p-3 mb-0">سجل الاشتراكات</h2>
    <?php if (!$history): ?><p class="text-body-secondary px-3 pb-3 mb-0">لا دفعات مسجلة بعد.</p><?php else: ?>
    <table class="table mb-0 table-cards">
      <thead><tr><th>تاريخ الدفع</th><th>الفترة</th><th class="num">المبلغ</th></tr></thead>
      <tbody><?php foreach ($history as $h): ?>
        <tr><td data-label="تاريخ الدفع" class="num"><?= e($h['paid_at']) ?></td><td data-label="الفترة" class="num"><?= e($h['period_from']) ?> ← <?= e($h['period_to']) ?></td><td data-label="المبلغ" class="num"><?= money($h['amount']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
  </section>
</div>
<?php if (!in_array($state, ['active', 'readonly'], true)): ?>
  <form method="post" action="<?= e(url('/logout')) ?>" class="mt-3"><?= csrf_field() ?><button class="btn btn-light">تسجيل الخروج</button></form>
<?php endif; ?>
