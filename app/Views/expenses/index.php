<?php $q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'category' => $f['category'], 'q' => $f['q']]); ?>
<div class="page-head">
  <div>
    <h1>المصاريف</h1>
    <p><?= num($pg->total) ?> مصروف · المجموع <strong><?= money($total) ?></strong></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/expenses/export', $q)) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal"
            data-fill="<?= json_attr(['_action' => url('/expenses'), '_title' => 'مصروف جديد', 'date' => today()]) ?>"><i class="bi bi-plus-lg"></i> إضافة مصروف</button>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/expenses')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="بحث في الملاحظات" aria-label="بحث"></div>
  <select name="category" class="form-select" data-autosubmit aria-label="التصنيف">
    <option value="">كل التصنيفات</option>
    <?php foreach ($categories as $c): ?><option<?= selected($c, $f['category']) ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span>من</span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span>إلى</span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary">عرض</button>
</form>

<div class="grid-main-side">
  <section>
  <?php if (!$rows): ?>
    <?php App\Core\View::partial('empty', ['icon' => 'bi-wallet2', 'title' => 'لا مصاريف في هذه الفترة']) ?>
  <?php else: ?>
    <div class="panel p-0">
      <table class="table align-middle mb-0 table-cards">
        <thead><tr><th>التاريخ</th><th>التصنيف</th><th class="num">المبلغ</th><th>ملاحظات</th><th>سجّله</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td data-label="التاريخ" class="num"><?= e($r['date']) ?></td>
            <td data-label="التصنيف"><span class="chip"><?= e($r['category'] ?: '—') ?></span></td>
            <td data-label="المبلغ" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
            <td data-label="ملاحظات"><?= e($r['note'] ?: '—') ?></td>
            <td data-label="سجّله"><?= e($r['recorded_by_name'] ?? '—') ?></td>
            <td class="text-end actions">
              <a class="btn btn-sm btn-light" href="<?= e(url('/expenses/' . $r['id'] . '/receipt')) ?>" target="_blank" rel="noopener" title="وصل"><i class="bi bi-printer"></i></a>
              <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#expenseModal" title="تعديل"
                      data-fill="<?= json_attr(['_action' => url('/expenses/' . $r['id']), '_title' => 'تعديل المصروف', 'amount' => (float) $r['amount'], 'date' => $r['date'], 'category' => $r['category'], 'note' => $r['note']]) ?>"><i class="bi bi-pencil"></i></button>
              <form method="post" action="<?= e(url('/expenses/' . $r['id'] . '/delete')) ?>" class="d-inline" data-confirm="حذف مصروف بقيمة <?= money($r['amount']) ?>؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
  <?php endif; ?>
  </section>
  <aside class="panel">
    <h2 class="h6 fw-bold">حسب التصنيف</h2>
    <?php if (!$byCategory): ?><p class="small text-body-secondary mb-0">لا بيانات.</p><?php else: ?>
      <ul class="bars">
        <?php foreach ($byCategory as $c): $pct = $total > 0 ? round($c['total'] / $total * 100) : 0; ?>
          <li><span><?= e($c['category'] ?: 'بدون تصنيف') ?></span><b class="num"><?= money($c['total'], false) ?></b><span class="meter" data-value="<?= (int) $pct ?>"><span></span></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <h2 class="h6 fw-bold mt-4">التصنيفات</h2>
    <ul class="cat-list">
      <?php foreach ($catRows as $c): ?>
        <li><span><?= e($c['name']) ?></span>
          <?php if ((int) $c['used'] === 0): ?>
            <form method="post" action="<?= e(url('/expenses/categories/' . $c['id'] . '/delete')) ?>" data-confirm="حذف التصنيف «<?= e($c['name']) ?>»؟"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger p-0" title="حذف" aria-label="حذف <?= e($c['name']) ?>"><i class="bi bi-x-lg"></i></button></form>
          <?php else: ?><small class="text-muted num"><?= (int) $c['used'] ?></small><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e(url('/expenses/categories')) ?>" class="d-flex gap-2 mt-2">
      <?= csrf_field() ?>
      <input class="form-control form-control-sm" name="name" maxlength="50" required placeholder="تصنيف جديد" aria-label="تصنيف جديد">
      <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-plus"></i> إضافة</button>
    </form>
  </aside>
</div>

<div class="modal fade" id="expenseModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>مصروف</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-6"><label class="form-label">المبلغ (أوقية)</label><input class="form-control num" type="number" name="amount" min="1" step="1" required></div>
        <div class="col-6"><label class="form-label">التاريخ</label><input class="form-control" type="date" name="date" required></div>
        <div class="col-12"><label class="form-label">التصنيف</label>
          <select class="form-select" name="category" required>
            <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
          </select>
          <div class="form-text">لتصنيف غير موجود: أضفه من قائمة «التصنيفات».</div></div>
        <div class="col-12"><label class="form-label">ملاحظات</label><textarea class="form-control" name="note" rows="2" maxlength="255"></textarea></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
