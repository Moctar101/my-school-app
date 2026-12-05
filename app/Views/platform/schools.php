<?php $labels = ['active' => 'مفعّلة', 'pending' => 'قيد المراجعة', 'suspended' => 'موقوفة', 'readonly' => 'منتهية (قراءة فقط)', 'expired' => 'منتهية']; ?>
<div class="page-head">
  <div><h1>المدارس</h1><p><?= count($rows) ?> مدرسة</p></div>
  <div class="page-actions">
    <form method="post" action="<?= e(url('/platform/demo')) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary" title="مدرسة بيانات وهمية للتجربة والعروض"><i class="bi bi-easel"></i> مدرسة العرض</button></form>
    <a class="btn btn-outline-secondary" href="<?= e(url('/platform/schools', ['q' => $q, 'state' => $state, 'export' => 1])) ?>"><i class="bi bi-filetype-csv"></i> تصدير</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/schools')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="اسم المدرسة أو المدينة أو الهاتف" aria-label="بحث"></div>
  <select name="state" class="form-select" data-autosubmit aria-label="الحالة">
    <option value="">كل الحالات</option>
    <?php foreach ($labels as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $state) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-secondary">بحث</button>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-buildings', 'title' => 'لا مدارس']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>المدرسة</th><th>الحالة</th><th>صالحة حتى</th><th class="num">التلاميذ</th><th>آخر دخول</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="المدرسة"><a href="<?= e(url('/platform/schools/' . $r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a>
          <small class="d-block text-body-secondary"><?= e($r['city']) ?> · <?= e(App\Models\Curriculum::STAGES[$r['stage']] ?? '') ?> · <span class="num"><?= e($r['phone']) ?></span></small></td>
        <td data-label="الحالة"><span class="status-dot st-<?= e($r['state']) ?>"></span><?= e($labels[$r['state']] ?? $r['state']) ?><?= (int) $r['is_exempt'] ? ' <span class="chip">معفاة</span>' : '' ?></td>
        <td data-label="صالحة حتى" class="num"><?= $r['days_left'] === null ? '—' : e(App\Core\Tenant::validUntil($r)) . ' (' . (int) $r['days_left'] . ' ي)' ?></td>
        <td data-label="التلاميذ" class="num"><?= num($r['students']) ?></td>
        <td data-label="آخر دخول"><?= $r['last_login'] ? e(date_ar($r['last_login'], true)) : '—' ?></td>
        <td class="text-end actions">
          <?php if ($r['status'] !== 'active'): ?>
            <form method="post" action="<?= e(url('/platform/schools/' . $r['id'] . '/activate')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-primary">تفعيل</button></form>
          <?php endif; ?>
          <a class="btn btn-sm btn-light" href="<?= e(url('/platform/schools/' . $r['id'])) ?>">إدارة</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
