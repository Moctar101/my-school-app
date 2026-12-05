<div class="page-head"><div><h1>إعدادات المنصة</h1><p>تظهر للمدارس في صفحة الدخول والتسجيل وصفحة الاشتراك.</p></div></div>
<form method="post" action="<?= e(url('/platform/settings')) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>الهوية والتواصل</legend>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">اسم المنصة</label><input class="form-control" name="platform_name" required maxlength="120" value="<?= e($s['platform_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label">البريد</label><input class="form-control" name="platform_email" dir="ltr" maxlength="120" value="<?= e($s['platform_email']) ?>"></div>
      <div class="col-md-6"><label class="form-label">الهاتف</label><input class="form-control num" name="platform_phone" dir="ltr" maxlength="40" value="<?= e($s['platform_phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label">واتساب (بالرمز الدولي)</label><input class="form-control num" name="platform_whatsapp" dir="ltr" maxlength="40" placeholder="222XXXXXXXX" value="<?= e($s['platform_whatsapp']) ?>"></div>
      <div class="col-12"><label class="form-label">شعار المنصة</label>
        <div class="photo-field"><div class="photo-preview square" id="plogo"><img src="<?= e(url('/logo')) ?>" alt=""></div>
          <input type="file" class="form-control w-auto" name="logo" accept="image/png,image/jpeg,image/webp" data-keep-png data-preview="plogo" aria-label="الشعار"></div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend>التسجيل والاشتراك</legend>
    <div class="row g-3">
      <div class="col-md-4"><div class="form-check form-switch mt-md-4"><input class="form-check-input" type="checkbox" name="registration_open" value="1" id="ro"<?= checked($s['registration_open'] === '1') ?>><label class="form-check-label" for="ro">التسجيل الذاتي للمدارس مفتوح</label></div></div>
      <div class="col-md-4"><label class="form-label">أيام الفترة التجريبية</label><input class="form-control num" type="number" name="trial_days" min="0" max="365" value="<?= e($s['trial_days']) ?>"></div>
      <div class="col-12"><label class="form-label">الأسعار وطريقة الدفع (تظهر للمدرسة عند انتهاء الاشتراك)</label>
        <textarea class="form-control" name="price_text" rows="3" maxlength="500" placeholder="مثال: 3000 أوقية للفصل الدراسي — الدفع عبر بنكيلي على الرقم …"><?= e($s['price_text']) ?></textarea></div>
    </div>
  </fieldset>
  <fieldset>
    <legend>الإعلانات والصيانة</legend>
    <div class="row g-3">
      <div class="col-12"><label class="form-label">إعلان يظهر لكل المدارس (اتركه فارغاً لإخفائه)</label><input class="form-control" name="announcement" maxlength="500" value="<?= e($s['announcement']) ?>"></div>
      <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="maintenance" value="1" id="mt"<?= checked($s['maintenance'] === '1') ?>><label class="form-check-label" for="mt"><strong>وضع الصيانة</strong> — يمنع دخول كل المدارس عدا المالك والحسابات المعلَّمة «مختبِر»</label></div></div>
      <div class="col-12"><label class="form-label">رسالة الصيانة</label><input class="form-control" name="maintenance_message" maxlength="500" value="<?= e($s['maintenance_message']) ?>"></div>
    </div>
  </fieldset>
  <div class="form-actions"><button class="btn btn-primary"><i class="bi bi-check2"></i> حفظ</button></div>
</form>
