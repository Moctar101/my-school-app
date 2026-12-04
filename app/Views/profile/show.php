<?php $u = user(); ?>
<div class="page-head"><div><h1>حسابي</h1><p><?= e($u['full_name']) ?> · <span dir="ltr"><?= e($u['username']) ?></span> · <?= e(role_label($u['role_id'])) ?></p></div></div>
<div class="grid-2 align-start">
  <form method="post" action="<?= e(url('/profile/password')) ?>" class="form-card" autocomplete="off">
    <?= csrf_field() ?>
    <h2 class="h6 fw-bold mb-3">تغيير كلمة المرور</h2>
    <div class="mb-3"><label class="form-label" for="cp">كلمة المرور الحالية</label><input class="form-control" type="password" id="cp" name="current_password" required dir="ltr" autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label" for="np">كلمة المرور الجديدة</label><input class="form-control" type="password" id="np" name="password" required minlength="8" dir="ltr" autocomplete="new-password"><div class="form-text">8 أحرف على الأقل تجمع حروفاً وأرقاماً.</div></div>
    <div class="mb-3"><label class="form-label" for="np2">تأكيد كلمة المرور</label><input class="form-control" type="password" id="np2" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
    <button class="btn btn-primary">تغيير كلمة المرور</button>
  </form>
  <section class="panel">
    <h2 class="h6 fw-bold mb-3">آخر عمليات الدخول</h2>
    <?php if (!$logins): ?><p class="small text-body-secondary mb-0">لا بيانات.</p><?php else: ?>
    <ul class="list-plain">
      <?php foreach ($logins as $l): ?>
        <li class="<?= $l['action'] === 'login_failed' ? 'text-danger' : '' ?>"><?= $l['action'] === 'login_failed' ? 'محاولة فاشلة' : 'دخول ناجح' ?> · <span class="num"><?= e($l['created_at']) ?></span> · <span class="num" dir="ltr"><?= e($l['ip']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="small text-body-secondary mt-2 mb-0">إن رأيت دخولاً لا تعرفه، غيّر كلمة المرور فوراً وأبلغ المدير.</p>
    <?php endif; ?>
  </section>
</div>
