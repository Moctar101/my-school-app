<?php use App\Core\Audit; ?>
<div class="page-head">
  <div>
    <h1>سجل النشاط</h1>
    <p>كل عمليات الدخول والإضافة والتعديل والحذف. محاولات الدخول الفاشلة خلال 24 ساعة: <strong class="<?= $failed24h > 10 ? 'text-danger' : '' ?>"><?= num($failed24h) ?></strong></p>
  </div>
</div>
<form class="filters" method="get" action="<?= e(url('/audit')) ?>">
  <select name="action" class="form-select" data-autosubmit aria-label="العملية">
    <option value="">كل العمليات</option>
    <?php foreach (Audit::LABELS as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $action) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="user_id" class="form-select" data-autosubmit aria-label="المستخدم">
    <option value="">كل المستخدمين</option>
    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= selected($u['id'], $userId) ?>><?= e($u['full_name'] ?: $u['username']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-activity', 'title' => 'لا نشاط مسجل']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-sm align-middle mb-0 table-cards">
    <thead><tr><th>الوقت</th><th>المستخدم</th><th>العملية</th><th>العنصر</th><th>تفاصيل</th><th>العنوان</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $bad = in_array($r['action'], ['login_failed', 'login_blocked', 'forbidden', 'delete'], true);
      $details = $r['details'] ? json_decode((string) $r['details'], true) : null; ?>
      <tr>
        <td data-label="الوقت" class="num text-nowrap"><?= e($r['created_at']) ?></td>
        <td data-label="المستخدم"><?= e($r['full_name'] ?? ($r['username'] ?? '—')) ?></td>
        <td data-label="العملية"><span class="chip <?= $bad ? 'chip-bad' : '' ?>"><?= e(Audit::LABELS[$r['action']] ?? $r['action']) ?></span></td>
        <td data-label="العنصر"><?= e(Audit::ENTITIES[$r['entity']] ?? $r['entity']) ?><?= $r['entity_id'] ? ' #' . (int) $r['entity_id'] : '' ?></td>
        <td data-label="تفاصيل" class="small">
          <?php if (is_array($details)): foreach ($details as $k => $v): ?><span class="kvp"><?= e($k) ?>: <?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></span><?php endforeach; endif; ?>
        </td>
        <td data-label="العنوان" class="num small" dir="ltr"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
