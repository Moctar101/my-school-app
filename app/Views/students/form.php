<?php
$editing = !empty($s['id']);
$v = static fn(string $k) => old($k, $s[$k] ?? '');
$action = $editing ? url('/students/' . $s['id']) : url('/students');
?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e($editing ? url('/students/' . $s['id']) : url('/students')) ?>"><i class="bi bi-arrow-right"></i> <?= $editing ? 'ملف التلميذ' : 'التلاميذ' ?></a>
    <h1><?= $editing ? 'تعديل: ' . e($s['full_name']) : 'إضافة تلميذ' ?></h1>
  </div>
</div>

<?php if (!$classes): ?>
  <div class="alert alert-warning">يجب إنشاء قسم واحد على الأقل قبل إضافة التلاميذ. <a href="<?= e(url('/classes')) ?>">إدارة الأقسام</a></div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>الهوية</legend>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="full_name">الاسم الكامل <span class="req">*</span></label>
        <input class="form-control" id="full_name" name="full_name" required minlength="3" maxlength="150" value="<?= e($v('full_name')) ?>">
      </div>
      <div class="col-md-4">
        <span class="form-label d-block">الجنس <span class="req">*</span></span>
        <div class="seg" role="radiogroup" aria-label="الجنس">
          <input type="radio" class="btn-check" name="gender" id="g-m" value="male"<?= checked($v('gender') !== 'female') ?>>
          <label class="btn" for="g-m">ذكر</label>
          <input type="radio" class="btn-check" name="gender" id="g-f" value="female"<?= checked($v('gender') === 'female') ?>>
          <label class="btn" for="g-f">أنثى</label>
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="birth_date">تاريخ الميلاد</label>
        <input type="date" class="form-control" id="birth_date" name="birth_date" max="<?= e(today()) ?>" value="<?= e($v('birth_date')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="national_id">الرقم الوطني (NNI)</label>
        <input class="form-control num" id="national_id" name="national_id" inputmode="numeric" pattern="\d{10}" maxlength="10" dir="ltr" value="<?= e($v('national_id')) ?>" data-digits>
        <div class="form-text">10 أرقام — اختياري (كثير من تلاميذ الأساسي بلا رقم وطني بعد)</div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="school_number">الرقم المدرسي <span class="req">*</span></label>
        <input class="form-control num" id="school_number" name="school_number" inputmode="numeric" maxlength="12" required dir="ltr" value="<?= e($v('school_number')) ?>" data-digits>
      </div>
    </div>
  </fieldset>

  <fieldset>
    <legend>التمدرس</legend>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="class_id">القسم <span class="req">*</span></label>
        <select class="form-select" id="class_id" name="class_id" required>
          <option value="">— اختر القسم —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $v('class_id')) ?>><?= e($c['name']) ?><?= isset($c['year_name']) && $editing ? ' — ' . e($c['year_name']) : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <?php if ($editing && !empty($s['year_name'])): ?><div class="form-text mt-2">تسجيل سنة <?= e($s['year_name']) ?>. للانتقال إلى سنة أخرى استعمل «ترحيل» من صفحة الأقسام.</div><?php endif; ?>
  </fieldset>

  <fieldset>
    <legend>أولياء الأمر</legend>
    <?php foreach ([1 => '', 2 => '2'] as $n => $k): ?>
    <div class="row g-3<?= $n === 2 ? ' mt-1' : '' ?>">
      <div class="col-12"><b class="small text-muted">ولي الأمر <?= $n === 1 ? 'الأول' : 'الثاني (اختياري)' ?></b></div>
      <div class="col-md-5">
        <label class="form-label" for="guardian<?= $k ?>_name">الاسم</label>
        <input class="form-control" id="guardian<?= $k ?>_name" name="guardian<?= $k ?>_name" maxlength="150" value="<?= e($v("guardian{$k}_name")) ?>">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="guardian<?= $k ?>_relation">الصلة</label>
        <select class="form-select" id="guardian<?= $k ?>_relation" name="guardian<?= $k ?>_relation">
          <option value="">—</option>
          <?php foreach (\App\Models\Student::RELATIONS as $rk => $rl): ?><option value="<?= e($rk) ?>"<?= selected($rk, $v("guardian{$k}_relation")) ?>><?= e($rl) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4">
        <label class="form-label" for="guardian<?= $k ?>_phone">الهاتف</label>
        <input type="tel" class="form-control num" id="guardian<?= $k ?>_phone" name="guardian<?= $k ?>_phone" inputmode="tel" maxlength="13" dir="ltr" placeholder="4XXXXXXX" value="<?= e($v("guardian{$k}_phone")) ?>">
      </div>
    </div>
    <?php endforeach; ?>
    <div class="mt-3">
      <span class="form-label d-block">الولي الأساسي (لرسائل واتساب والإشعارات)</span>
      <div class="seg" role="radiogroup" aria-label="الولي الأساسي">
        <input type="radio" class="btn-check" name="primary_guardian" id="pg1" value="1"<?= checked((int) $v('primary_guardian') !== 2) ?>>
        <label class="btn" for="pg1">الأول</label>
        <input type="radio" class="btn-check" name="primary_guardian" id="pg2" value="2"<?= checked((int) $v('primary_guardian') === 2) ?>>
        <label class="btn" for="pg2">الثاني</label>
      </div>
    </div>
  </fieldset>

  <?php if (can([1])): ?>
  <fieldset>
    <legend>الرسوم الشهرية</legend>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="monthly_fee">رسوم خاصة بالتلميذ (أوقية)</label>
        <input type="number" class="form-control num" id="monthly_fee" name="monthly_fee" min="0" step="1" value="<?= e($v('monthly_fee') === null || $v('monthly_fee') === '' ? '' : (int) $v('monthly_fee')) ?>" placeholder="رسوم القسم">
        <div class="form-text">اتركه فارغاً لتطبيق رسوم القسم/المدرسة، و<b>0</b> = معفى.</div>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="fee_note">سبب التخفيض أو الإعفاء</label>
        <input class="form-control" id="fee_note" name="fee_note" maxlength="100" value="<?= e($v('fee_note')) ?>" placeholder="مثال: تخفيض الإخوة، منحة، ابن موظف">
      </div>
    </div>
  </fieldset>
  <?php endif; ?>

  <fieldset>
    <legend>الصورة</legend>
    <div class="photo-field">
      <div class="photo-preview" id="photoPreview">
        <?php if ($editing && !empty($s['photo'])): ?>
          <img src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="صورة التلميذ">
        <?php else: ?>
          <i class="bi bi-person" aria-hidden="true"></i>
        <?php endif; ?>
      </div>
      <div>
        <input type="file" class="form-control" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photoPreview" aria-label="صورة التلميذ">
        <div class="form-text">صورة من الهاتف مباشرة: تُصغَّر تلقائياً قبل الرفع (JPG أو PNG أو WEBP).</div>
        <?php if ($editing && !empty($s['photo'])): ?>
          <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="rmp"><label class="form-check-label" for="rmp">حذف الصورة الحالية</label></div>
        <?php endif; ?>
      </div>
    </div>
  </fieldset>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $editing ? 'حفظ التعديلات' : 'حفظ التلميذ' ?></button>
    <?php if (!$editing): ?>
      <button type="submit" name="add_another" value="1" class="btn btn-outline-primary">حفظ وإضافة آخر</button>
    <?php endif; ?>
    <a href="<?= e($editing ? url('/students/' . $s['id']) : url('/students')) ?>" class="btn btn-light">إلغاء</a>
  </div>
</form>
