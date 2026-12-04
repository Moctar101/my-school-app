<?php use App\Core\Audit; ?>
<div class="page-head"><div><h1>سجل النشاط العام</h1><p>كل العمليات في كل المدارس، بما فيها دخولك للدعم الفني.</p></div></div>
<form class="filters" method="get" action="<?= e(url('/platform/audit')) ?>">
  <select name="school_id" class="form-select" data-autosubmit aria-label="المدرسة">
    <option value="">كل المدارس</option>
    <?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $schoolId) ?>><?= e($s['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="action" class="form-select" data-autosubmit aria-label="العملية">
    <option value="">كل العمليات</option>
    <?php foreach (Audit::LABELS as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $action) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-activity', 'title' => 'لا نشاط']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-sm align-middle mb-0 table-cards">
    <thead><tr><th>الوقت</th><th>المدرسة</th><th>المستخدم</th><th>العملية</th><th>تفاصيل</th><th>العنوان</th></tr></thead>
    <tbody><?php foreach ($rows as $r): $details = $r['details'] ? json_decode((string) $r['details'], true) : null; ?>
      <tr>
        <td data-label="الوقت" class="num text-nowrap"><?= e($r['created_at']) ?></td>
        <td data-label="المدرسة"><?= e($r['school_name'] ?? 'المنصة') ?></td>
        <td data-label="المستخدم"><?= e($r['full_name'] ?? '—') ?></td>
        <td data-label="العملية"><span class="chip <?= in_array($r['action'], ['login_failed', 'login_blocked', 'forbidden', 'delete', 'impersonate'], true) ? 'chip-bad' : '' ?>"><?= e(Audit::LABELS[$r['action']] ?? $r['action']) ?></span> <?= e(Audit::ENTITIES[$r['entity']] ?? $r['entity']) ?></td>
        <td data-label="تفاصيل" class="small"><?php if (is_array($details)): foreach ($details as $k => $v): ?><span class="kvp"><?= e($k) ?>: <?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></span><?php endforeach; endif; ?></td>
        <td data-label="العنوان" class="num small" dir="ltr"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
