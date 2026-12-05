<?php
$phone = App\Core\Settings::platform('platform_phone', '');
$wa = App\Core\Settings::platform('platform_whatsapp', '');
$texts = [
    'pending'     => ['bi-hourglass-split', 'طلب التسجيل قيد المراجعة', 'سجّلنا مدرستك وسنفعّل الحساب بعد التحقق من البيانات. يمكنك التواصل معنا لتسريع التفعيل.'],
    'suspended'   => ['bi-pause-circle', 'حساب المدرسة موقوف', 'أُوقف حساب المدرسة مؤقتاً. بياناتكم محفوظة كاملة. تواصل مع إدارة المنصة لمعرفة السبب وإعادة التفعيل.'],
    'expired'     => ['bi-calendar-x', 'انتهى اشتراك المدرسة', 'انتهت أيضاً مهلة القراءة والتصدير (' . App\Core\Tenant::GRACE_DAYS . ' يوماً). بياناتكم محفوظة كاملة، وتعود كما هي فور تجديد الاشتراك.'],
    'maintenance' => ['bi-tools', 'صيانة', $message ?? ''],
    'missing'     => ['bi-question-circle', 'لا توجد مدرسة مرتبطة بهذا الحساب', 'تواصل مع إدارة المنصة.'],
];
[$icon, $title, $text] = $texts[$state] ?? $texts['missing'];
?>
<div class="state-card">
  <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
  <h2 class="h5 fw-bold"><?= e($title) ?></h2>
  <?php if (!empty($school['name'])): ?><p class="fw-semibold mb-1"><?= e($school['name']) ?></p><?php endif; ?>
  <p class="text-body-secondary"><?= e($text) ?></p>
  <?php if ($state === 'expired' && ($price = App\Core\Settings::platform('price_text'))): ?>
    <p class="small"><?= nl2br(e($price)) ?></p>
  <?php endif; ?>
  <?php if ($phone || $wa): ?>
    <p class="small mb-3">
      <?php if ($phone): ?><a href="tel:<?= e($phone) ?>" class="num"><i class="bi bi-telephone"></i> <?= e($phone) ?></a><?php endif; ?>
      <?php if ($wa): ?> · <a href="https://wa.me/<?= e(preg_replace('/\D/', '', $wa)) ?>" rel="noopener" class="num"><i class="bi bi-whatsapp"></i> واتساب</a><?php endif; ?>
    </p>
  <?php endif; ?>
  <?php if (App\Core\Auth::check()): ?>
    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-light">تسجيل الخروج</button></form>
  <?php endif; ?>
</div>
