<?php if (!empty($announcement)): ?>
  <div class="alert alert-info py-2 small" role="status"><?= e($announcement) ?></div>
<?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" class="auth-form" autocomplete="on" novalidate data-remember-code>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-3">تسجيل الدخول</h2>
  <div class="mb-3">
    <label for="school_code" class="form-label">رمز المدرسة</label>
    <input type="text" id="school_code" name="school_code" class="form-control form-control-lg" maxlength="20"
           autocomplete="organization" autocapitalize="none" spellcheck="false" dir="ltr" value="<?= e($schoolCode ?? '') ?>"<?= empty($schoolCode) ? ' autofocus' : '' ?>>
    <div class="form-text">يعطيك إياه مدير المدرسة، ويُحفظ على هذا الجهاز بعد أول دخول.</div>
  </div>
  <div class="mb-3">
    <label for="username" class="form-label">اسم المستخدم</label>
    <input type="text" id="username" name="username" class="form-control form-control-lg" required maxlength="100"
           autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr" value="<?= e(old('username')) ?>"<?= empty($schoolCode) ? '' : ' autofocus' ?>>
  </div>
  <div class="mb-3">
    <label for="password" class="form-label">كلمة المرور</label>
    <div class="input-group input-group-lg">
      <input type="password" id="password" name="password" class="form-control" required maxlength="128" autocomplete="current-password" dir="ltr">
      <button type="button" class="btn btn-outline-secondary" data-action="toggle-password" data-target="password" aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button>
    </div>
  </div>
  <div class="form-check mb-4">
    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
    <label class="form-check-label" for="remember">تذكرني 30 يوماً</label>
    <div class="form-text">على هاتفك الشخصي فقط. تُلغيه متى شئت من «حسابي».</div>
  </div>
  <button type="submit" class="btn btn-primary btn-lg w-100">دخول</button>
  <?php if (!empty($registrationOpen)): ?>
    <p class="text-center small mt-3 mb-0">مدرستك غير مسجلة بعد؟ <a href="<?= e(url('/register')) ?>">سجّل مدرستك</a></p>
  <?php endif; ?>
</form>
