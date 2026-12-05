<div class="page-head">
  <div><h1>الإعدادات</h1><p>تظهر هذه البيانات في الوصولات وكشوف الدرجات والقوائم المطبوعة.</p></div>
</div>

<form method="post" action="<?= e(url('/settings')) ?>" enctype="multipart/form-data" class="form-card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>المدرسة</legend>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="sn">اسم المدرسة</label><input class="form-control" id="sn" name="school_name" required maxlength="150" value="<?= e($s['school_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="snf">الاسم بالفرنسية</label><input class="form-control" id="snf" name="school_name_fr" dir="ltr" maxlength="150" value="<?= e($s['school_name_fr']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="ss">الشعار النصي</label><input class="form-control" id="ss" name="school_slogan" maxlength="150" value="<?= e($s['school_slogan']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="dn">اسم المدير (للكشوف)</label><input class="form-control" id="dn" name="director_name" maxlength="150" value="<?= e($s['director_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="sp">الهاتف</label><input class="form-control" id="sp" name="school_phone" maxlength="60" value="<?= e($s['school_phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="sa">العنوان</label><input class="form-control" id="sa" name="school_address" maxlength="200" value="<?= e($s['school_address']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="dr">الإدارة الجهوية للتهذيب (DREN)</label><input class="form-control" id="dr" name="dren" maxlength="100" value="<?= e($s['dren']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="id">مفتشية المقاطعة (IDEN)</label><input class="form-control" id="id" name="iden" maxlength="100" value="<?= e($s['iden']) ?>"></div>
      <div class="col-12">
        <label class="form-label">الشعار (Logo)</label>
        <div class="photo-field">
          <div class="photo-preview square" id="logoPreview"><img src="<?= e(url('/logo')) ?>" alt="الشعار الحالي"></div>
          <div><input type="file" class="form-control" name="logo" accept="image/png,image/jpeg,image/webp" data-keep-png data-preview="logoPreview" aria-label="الشعار"><div class="form-text">يفضّل PNG بخلفية شفافة.</div></div>
        </div>
      </div>
    </div>
  </fieldset>

  <fieldset>
    <legend>السنة الدراسية والرسوم</legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="cy">السنة الحالية</label>
        <select class="form-select" id="cy" name="current_year_id"><option value="">أحدث سنة</option><?php foreach ($years as $y): ?><option value="<?= (int) $y['id'] ?>"<?= selected($y['id'], $s['current_year_id']) ?>><?= e($y['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="ysm">شهر بداية الدراسة</label>
        <select class="form-select" id="ysm" name="year_start_month"><?php foreach (month_names() as $n => $m): ?><option value="<?= $n ?>"<?= selected($n, $s['year_start_month']) ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="ymc">عدد الأشهر المدفوعة</label><input class="form-control num" type="number" id="ymc" name="year_months_count" min="1" max="12" value="<?= e($s['year_months_count']) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="mf">الرسوم الشهرية الافتراضية</label><input class="form-control num" type="number" id="mf" name="monthly_fee" min="0" value="<?= e($s['monthly_fee']) ?>"><div class="form-text">تُطبَّق على كل التلاميذ ما لم تُحدَّد رسوم للقسم أو للتلميذ (0 = غير محددة).</div></div>
      <div class="col-md-4"><label class="form-label" for="ld">آخر يوم للدفع دون تأخير</label><input class="form-control num" type="number" id="ld" name="late_day" min="1" max="28" value="<?= e($s['late_day']) ?>"></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>التقييم والنتائج</legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="stage">مراحل المدرسة</label>
        <select class="form-select" id="stage" name="stage"><?php foreach (App\Models\Curriculum::STAGES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $school['stage'] ?? 'primary') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label" for="gs">معدل الأساسي يُحسب من</label>
        <select class="form-select" id="gs" name="grade_scale"><option value="20"<?= selected('20', $s['grade_scale']) ?>>20</option><option value="10"<?= selected('10', $s['grade_scale']) ?>>10</option></select></div>
      <div class="col-md-4"><label class="form-label" for="pp">معدل الانتقال في الأساسي</label><input class="form-control num" type="number" step="0.25" min="0" max="20" id="pp" name="primary_pass" value="<?= e($s['primary_pass']) ?>" placeholder="نصف السلّم"></div>
      <div class="col-md-4"><label class="form-label" for="sp2">معدل الانتقال في الإعدادي والثانوي (من 20)</label><input class="form-control num" type="number" step="0.25" min="0" max="20" id="sp2" name="secondary_pass" value="<?= e($s['secondary_pass']) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="cw">وزن الامتحان مقابل معدل الفرضين</label><input class="form-control num" type="number" step="0.5" min="0" max="5" id="cw" name="comp_weight" value="<?= e($s['comp_weight']) ?>">
        <div class="form-text">2 تعني: معدل المادة = (معدل الفرضين + الامتحان × 2) ÷ 3</div></div>
      <div class="col-12"><span class="form-label d-block">وزن كل فصل في المعدل السنوي</span>
        <div class="row g-2">
          <?php foreach (array_values(App\Models\Result::TERMS) as $i => $t): ?>
            <div class="col-4"><label class="form-label small" for="tw<?= $i + 1 ?>">الفصل <?= e($t) ?></label>
              <input class="form-control num" type="number" step="0.5" min="0" max="5" id="tw<?= $i + 1 ?>" name="term_w<?= $i + 1 ?>" value="<?= e($s['term_w' . ($i + 1)]) ?>"></div>
          <?php endforeach; ?>
        </div>
        <div class="form-text">1 و1 و1 = متوسط بسيط (الافتراضي). مثال: 1 و1 و2 تعني أن الفصل الثالث يُحسب مرتين: (ف1 + ف2 + ف3 × 2) ÷ 4</div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend>الأرشيف</legend>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="pad">الحذف النهائي بعد الأرشفة بـ (يوماً)</label>
        <input class="form-control num" type="number" min="0" max="3650" id="pad" name="purge_after_days" value="<?= e($s['purge_after_days']) ?>">
        <div class="form-text">التلميذ أو الموظف المؤرشف يبقى بكل سجله. بعد هذه المدة يستطيع المدير حذفه نهائياً، إلا إن كانت له دفعات أو رواتب.</div></div>
    </div>
  </fieldset>
  <fieldset>
    <legend>رسائل واتساب لأولياء الأمور</legend>
    <p class="form-text mt-0">تُفتح الرسالة جاهزة في واتساب على هاتفك أو حاسوبك (دون أي اشتراك). المتغيرات المتاحة:
      <code>{guardian}</code> <code>{student}</code> <code>{class}</code> <code>{months}</code> <code>{amount}</code> <code>{date}</code> <code>{school}</code></p>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="war">تذكير بالرسوم المتأخرة</label><textarea class="form-control" id="war" name="wa_reminder" rows="4" maxlength="600"><?= e($s['wa_reminder']) ?></textarea></div>
      <div class="col-md-6"><label class="form-label" for="waa">إشعار غياب</label><textarea class="form-control" id="waa" name="wa_absence" rows="4" maxlength="600"><?= e($s['wa_absence']) ?></textarea></div>
    </div>
  </fieldset>
  <div class="form-actions"><button class="btn btn-primary"><i class="bi bi-check2"></i> حفظ الإعدادات</button></div>
</form>
