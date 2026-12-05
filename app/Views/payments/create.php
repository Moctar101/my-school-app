<?php
use App\Models\Fee;

$monthly = $feeType === 'monthly';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url('/payments')) ?>"><i class="bi bi-arrow-right"></i> الرسوم</a>
    <h1>تسجيل دفعة</h1>
  </div>
  <?php if ($student): ?>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/students/' . $student['id'] . '/statement')) ?>" target="_blank" rel="noopener"><i class="bi bi-journal-text"></i> كشف الحساب</a>
  </div>
  <?php endif; ?>
</div>

<form method="post" action="<?= e(url('/payments')) ?>" class="form-card pay-form" data-pay-form novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>التلميذ</legend>
    <input type="hidden" name="student_id" value="<?= (int) ($student['id'] ?? 0) ?>" data-student-id>
    <div class="student-picked<?= $student ? '' : ' d-none' ?>" data-student-picked>
      <span class="avatar"><?= e($student ? initials($student['full_name']) : '') ?></span>
      <span><strong data-student-name><?= e($student['full_name'] ?? '') ?></strong><small data-student-class><?= e($student['class_name'] ?? '') ?></small></span>
      <span class="fee-badge ms-auto" data-due-label><?= $student ? ($fee === null ? 'الرسوم غير محددة' : ($fee > 0 ? 'الرسوم: ' . money($fee) : 'معفى من الرسوم')) : '' ?></span>
      <button type="button" class="btn btn-sm btn-light" data-action="change-student">تغيير</button>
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
    <legend>نوع الدفعة</legend>
    <select class="form-select fee-type" name="fee_type" data-fee-type aria-label="نوع الدفعة">
      <?php foreach (Fee::TYPES as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($k, $feeType) ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </fieldset>

  <fieldset data-monthly-only<?= $monthly ? '' : ' hidden' ?>>
    <legend>الأشهر</legend>
    <div class="month-picks" data-months>
      <?php foreach ($months as $m):
        $st = $state[$m['period']] ?? ['status' => 'unpaid', 'remaining' => null];
        $closed = in_array($st['status'], ['paid', 'exempt'], true);
        $small = match ($st['status']) {
            'paid' => 'مدفوع', 'exempt' => 'معفى',
            'partial' => 'باقي ' . ($st['remaining'] !== null ? money($st['remaining'], false) : ''),
            default => (string) $m['year'],
        }; ?>
        <input type="checkbox" class="btn-check" name="months[]" id="m-<?= e($m['period']) ?>" value="<?= e($m['period']) ?>"
               data-year="<?= (int) $m['year'] ?>"<?= $st['status'] === 'partial' && $st['remaining'] !== null ? ' data-remaining="' . e($st['remaining']) . '"' : '' ?>
               <?= $closed ? 'disabled' : '' ?><?= !$closed && $preselect === $m['period'] ? ' checked' : '' ?>>
        <label class="btn month-pick<?= $closed ? ' is-paid' : '' ?><?= $st['status'] === 'partial' ? ' is-partial' : '' ?>" for="m-<?= e($m['period']) ?>">
          <?= e($m['short']) ?><small><?= e($small) ?></small>
        </label>
      <?php endforeach; ?>
    </div>
    <p class="form-text mb-0">يمكن الدفع الجزئي: أدخل المبلغ المدفوع فعلاً، ويبقى الشهر «جزئياً» حتى يكتمل.</p>
  </fieldset>

  <fieldset>
    <legend>المبلغ وطريقة الدفع</legend>
    <div class="row g-3">
      <div class="col-sm-4" data-monthly-only<?= $monthly ? '' : ' hidden' ?>>
        <label class="form-label" for="monthly_fee">المبلغ لكل شهر (أوقية)</label>
        <input type="number" class="form-control num" id="monthly_fee" name="monthly_fee" min="1" step="1" value="<?= $fee ? e((int) $fee) : '' ?>" data-fee data-due="<?= $fee ? e((int) $fee) : '' ?>">
      </div>
      <div class="col-sm-4" data-other-only<?= $monthly ? ' hidden' : '' ?>>
        <label class="form-label" for="amount">المبلغ (أوقية)</label>
        <input type="number" class="form-control num" id="amount" name="amount" min="1" step="1" data-amount>
      </div>
      <div class="col-sm-4">
        <label class="form-label" for="paid_at">تاريخ الدفع</label>
        <input type="date" class="form-control" id="paid_at" name="paid_at" required value="<?= e(today()) ?>" max="<?= e(today()) ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" for="method">طريقة الدفع</label>
        <select class="form-select" id="method" name="method">
          <?php foreach (Fee::METHODS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6">
        <label class="form-label" for="reference">مرجع العملية</label>
        <input class="form-control num" id="reference" name="reference" maxlength="60" dir="ltr" placeholder="رقم عملية بنكيلي/مصرفي/سداد أو رقم الشيك">
      </div>
      <div class="col-sm-6">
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
