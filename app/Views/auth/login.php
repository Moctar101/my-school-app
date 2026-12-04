<?php if (!empty($announcement)): ?>
  <div class="alert alert-info py-2 small" role="status"><?= e($announcement) ?></div>
<?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" class="auth-form" autocomplete="on" novalidate>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-3">تسجيل الدخول</h2>
  <div class="mb-3">
    <label for="username" class="form-label">اسم المستخدم</label>
    <input type="text" id="username" name="username" class="form-control form-control-lg" required maxlength="100"
           autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr" value="<?= e(old('username')) ?>" autofocus>
  </div>
  <div class="mb-4">
    <label for="password" class="form-label">كلمة المرور</label>
    <div class="input-group input-group-lg">
      <input type="password" id="password" name="password" class="form-control" required maxlength="128" autocomplete="current-password" dir="ltr">
      <button type="button" class="btn btn-outline-secondary" data-action="toggle-password" data-target="password" aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button>
    </div>
  </div>
  <button type="submit" class="btn btn-primary btn-lg w-100">دخول</button>
  <?php if (!empty($registrationOpen)): ?>
    <p class="text-center small mt-3 mb-0">مدرستك غير مسجلة بعد؟ <a href="<?= e(url('/register')) ?>">سجّل مدرستك</a></p>
  <?php endif; ?>
</form>
