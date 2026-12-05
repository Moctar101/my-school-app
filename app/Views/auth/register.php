<?php if (!$open): ?>
  <div class="text-center">
    <h2 class="h5 fw-bold">التسجيل مغلق حالياً</h2>
    <p class="text-body-secondary">تواصل مع إدارة المنصة لإضافة مدرستك.</p>
    <a href="<?= e(url('/login')) ?>" class="btn btn-light">العودة لتسجيل الدخول</a>
  </div>
<?php else: ?>
<form method="post" action="<?= e(url('/register')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <h2 class="h5 fw-bold mb-1">تسجيل مدرسة جديدة</h2>
  <p class="small text-body-secondary mb-3">يُفعَّل الحساب فوراً بفترة تجريبية مجانية. اختر رمزاً قصيراً لمدرستك: يُطلب عند كل دخول مع اسم المستخدم.</p>
  <div class="hp" aria-hidden="true"><label>الموقع<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

  <div class="mb-3"><label class="form-label" for="school_name">اسم المدرسة</label>
    <input class="form-control" id="school_name" name="school_name" required minlength="3" maxlength="150" value="<?= e(old('school_name')) ?>"></div>
  <div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label" for="stage">المرحلة</label>
      <select class="form-select" id="stage" name="stage">
        <?php foreach (App\Models\Curriculum::STAGES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, old('stage', 'primary')) ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6"><label class="form-label" for="city">المدينة / المقاطعة</label>
      <input class="form-control" id="city" name="city" required maxlength="80" value="<?= e(old('city')) ?>"></div>
  </div>
  <div class="mb-3"><label class="form-label" for="school_code">رمز المدرسة (للدخول)</label>
    <input class="form-control" id="school_code" name="school_code" required dir="ltr" autocapitalize="none" spellcheck="false" maxlength="20"
           pattern="[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]" placeholder="najah" value="<?= e(old('school_code')) ?>">
    <div class="form-text">حروف لاتينية صغيرة وأرقام، مثل: najah أو elfalah-nkt. يكتبه كل موظفيك عند الدخول.</div></div>
  <div class="mb-3"><label class="form-label" for="phone">هاتف المدرسة</label>
    <input class="form-control" id="phone" name="phone" type="tel" inputmode="tel" required dir="ltr" placeholder="4XXXXXXX" value="<?= e(old('phone')) ?>"></div>
  <hr>
  <p class="small fw-semibold mb-2">حساب مدير المدرسة</p>
  <div class="mb-3"><label class="form-label" for="full_name">الاسم الكامل</label>
    <input class="form-control" id="full_name" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
  <div class="mb-3"><label class="form-label" for="username">اسم المستخدم (حروف لاتينية)</label>
    <input class="form-control" id="username" name="username" required dir="ltr" autocomplete="username" pattern="[A-Za-z0-9_.\-]{3,50}" value="<?= e(old('username')) ?>"></div>
  <div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label" for="password">كلمة المرور</label>
      <input type="password" class="form-control" id="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"></div>
    <div class="col-6"><label class="form-label" for="password_confirmation">التأكيد</label>
      <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
  </div>
  <div class="form-text mb-3">8 أحرف على الأقل، تجمع بين الحروف والأرقام.</div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="terms" value="1" id="terms" required>
    <label class="form-check-label small" for="terms">أتعهد بصحة بيانات المدرسة، وبأن بيانات التلاميذ ستُستعمل لأغراض التسيير المدرسي فقط.</label></div>
  <button class="btn btn-primary w-100" type="submit">إرسال طلب التسجيل</button>
  <p class="text-center small mt-3 mb-0">لديك حساب؟ <a href="<?= e(url('/login')) ?>">سجّل الدخول</a></p>
</form>
<?php endif; ?>
