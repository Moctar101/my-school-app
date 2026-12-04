<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url('/payments')) ?>"><i class="bi bi-arrow-right"></i> الرسوم</a>
    <h1>تسجيل دفعة</h1>
  </div>
</div>

<form method="post" action="<?= e(url('/payments')) ?>" class="form-card pay-form" data-pay-form novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>التلميذ</legend>
    <input type="hidden" name="student_id" value="<?= (int) ($student['id'] ?? 0) ?>" data-student-id>
    <div class="student-picked<?= $student ? '' : ' d-none' ?>" data-student-picked>
      <span class="avatar"><?= e($student ? initials($student['full_name']) : '') ?></span>
      <span><strong data-student-name><?= e($student['full_name'] ?? '') ?></strong><small data-student-class><?= e($student['class_name'] ?? '') ?></small></span>
      <button type="button" class="btn btn-sm btn-light ms-auto" data-action="change-student">تغيير</button>
    </div>
    <div class="student-search<?= $student ? ' d-none' : '' ?>" data-student-search>
      <div class="row g-2">
        <div class="col-sm-5">
          <select class="form-select" data-search-class aria-label="القسم">
            <option value="">كل الأقسام</option>
            <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-7 position-relative">
          <input type="search" class="form-control" placeholder="اكتب اسم التلميذ أو رقمه…" autocomplete="off" data-search-input aria-label="بحث عن تلميذ" aria-autocomplete="list" aria-controls="studentResults">
          <ul class="suggest" id="studentResults" role="listbox" data-search-results hidden></ul>
        </div>
      </div>
    </div>
  </fieldset>

  <fieldset>
    <legend>الأشهر</legend>
    <div class="month-picks" data-months>
      <?php foreach ($months as $m): $isPaid = isset($paid[$m['period']]); ?>
        <input type="checkbox" class="btn-check" name="months[]" id="m-<?= e($m['period']) ?>" value="<?= e($m['period']) ?>"
               <?= $isPaid ? 'disabled' : '' ?><?= !$isPaid && $preselect === $m['period'] ? ' checked' : '' ?>>
        <label class="btn month-pick<?= $isPaid ? ' is-paid' : '' ?>" for="m-<?= e($m['period']) ?>">
          <?= e($m['short']) ?><small><?= $isPaid ? 'مدفوع' : $m['year'] ?></small>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset>
    <legend>المبلغ</legend>
    <div class="row g-3">
      <div class="col-sm-4">
        <label class="form-label" for="monthly_fee">رسوم الشهر الواحد (أوقية)</label>
        <input type="number" class="form-control num" id="monthly_fee" name="monthly_fee" min="1" step="1" required value="<?= $fee > 0 ? e((int) $fee) : '' ?>" data-fee>
      </div>
      <div class="col-sm-4">
        <label class="form-label" for="paid_at">تاريخ الدفع</label>
        <input type="date" class="form-control" id="paid_at" name="paid_at" required value="<?= e(today()) ?>" max="<?= e(today()) ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" for="note">ملاحظة</label>
        <input class="form-control" id="note" name="note" maxlength="255" placeholder="اختياري">
      </div>
    </div>
    <div class="pay-total" aria-live="polite">المجموع: <b data-total>0</b> أوقية <span data-total-detail></span></div>
  </fieldset>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-printer"></i> حفظ وطباعة الوصل</button>
    <a class="btn btn-light btn-lg" href="<?= e(url('/payments')) ?>">إلغاء</a>
  </div>
</form>
