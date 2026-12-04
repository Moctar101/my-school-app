<form method="post" action="<?= e(url('/setup')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-1">إنشاء حساب مالك المنصة</h2>
  <p class="small text-body-secondary mb-3">يظهر هذا مرة واحدة فقط، ويتطلب مفتاح الإعداد المكتوب في <code>app/config/config.php</code>.</p>
  <div class="mb-3"><label class="form-label" for="setup_key">مفتاح الإعداد</label>
    <input type="password" class="form-control" id="setup_key" name="setup_key" required dir="ltr" autocomplete="off"></div>
  <div class="mb-3"><label class="form-label" for="full_name">الاسم الكامل</label>
    <input class="form-control" id="full_name" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="username">اسم المستخدم</label>
    <input class="form-control" id="username" name="username" required dir="ltr" autocomplete="username" value="<?= e(old('username')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="password">كلمة المرور</label>
    <input type="password" class="form-control" id="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"></div>
  <div class="mb-4"><label class="form-label" for="password_confirmation">تأكيد كلمة المرور</label>
    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
  <button class="btn btn-primary w-100" type="submit">إنشاء الحساب</button>
</form>
