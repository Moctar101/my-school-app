<?php use App\Models\Fee;
$label = Fee::lineLabel($p); ?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url('/payments', ['class_id' => $p['class_id']])) ?>"><i class="bi bi-arrow-right"></i> رسوم <?= e($p['class_name']) ?></a>
    <h1><?= e($label) ?></h1>
    <p><a href="<?= e(url('/students/' . $p['student_id'])) ?>"><?= e($p['full_name']) ?></a> · رقم الوصل <span class="num">R-<?= str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT) ?></span></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/receipt', ['ids' => $p['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> طباعة الوصل</a>
  </div>
</div>

<div class="grid-main-side">
  <form method="post" action="<?= e(url('/payments/' . $p['id'])) ?>" class="form-card">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-sm-4"><label class="form-label" for="amount">المبلغ (أوقية)</label><input class="form-control num" type="number" min="1" id="amount" name="amount" required value="<?= e((float) $p['amount']) ?>"></div>
      <div class="col-sm-4"><label class="form-label" for="paid_at">تاريخ الدفع</label><input class="form-control" type="date" id="paid_at" name="paid_at" required max="<?= e(today()) ?>" value="<?= e($p['paid_at']) ?>"></div>
      <div class="col-sm-4"><label class="form-label" for="method">طريقة الدفع</label><select class="form-select" id="method" name="method"><?php foreach (Fee::METHODS as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $p['method'] ?: 'cash') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-sm-6"><label class="form-label" for="reference">مرجع العملية</label><input class="form-control num" dir="ltr" id="reference" name="reference" maxlength="60" value="<?= e($p['reference']) ?>"></div>
      <div class="col-sm-6"><label class="form-label" for="note">ملاحظة</label><input class="form-control" id="note" name="note" maxlength="255" value="<?= e($p['note']) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary">حفظ التعديل</button></div>
  </form>
  <aside class="panel danger-zone">
    <h2 class="h6 fw-bold">حذف الدفعة</h2>
    <p class="small text-body-secondary">يُسجَّل الحذف في سجل النشاط باسمك.</p>
    <form method="post" action="<?= e(url('/payments/' . $p['id'] . '/delete')) ?>" data-confirm="حذف دفعة <?= e($label) ?> لـ <?= e($p['full_name']) ?>؟">
      <?= csrf_field() ?><button class="btn btn-outline-danger w-100"><i class="bi bi-trash"></i> حذف الدفعة</button>
    </form>
  </aside>
</div>
