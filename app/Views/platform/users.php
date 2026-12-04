<?php $me = App\Core\Auth::id(); ?>
<div class="page-head">
  <div><h1>كل المستخدمين</h1><p>المختبِرون يستطيعون الدخول أثناء وضع الصيانة لتجربة التحديثات.</p></div>
  <div class="page-actions"><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ownerModal" data-fill="<?= json_attr(['_action' => url('/platform/users'), '_title' => 'مشرف منصة جديد', '_new' => 1]) ?>"><i class="bi bi-person-plus"></i> مشرف منصة</button></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/users')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="اسم المستخدم أو الاسم أو المدرسة" aria-label="بحث"></div>
  <label class="form-check d-flex align-items-center gap-2 m-0"><input class="form-check-input m-0" type="checkbox" name="testers" value="1" data-autosubmit<?= checked(($_GET['testers'] ?? '') === '1') ?>> المختبِرون فقط</label>
  <button class="btn btn-secondary">بحث</button>
</form>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الحساب</th><th>المدرسة</th><th>الدور</th><th>آخر دخول</th><th class="text-end"></th></tr></thead>
    <tbody><?php foreach ($rows as $u): ?>
      <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
        <td data-label="الحساب"><strong><?= e($u['full_name']) ?></strong><small class="d-block num" dir="ltr"><?= e($u['username']) ?></small></td>
        <td data-label="المدرسة"><?php if ($u['school_id']): ?><a href="<?= e(url('/platform/schools/' . $u['school_id'])) ?>"><?= e($u['school_name']) ?></a><?php else: ?>—<?php endif; ?></td>
        <td data-label="الدور"><?= e(role_label((int) $u['role_id'])) ?><?= (int) $u['is_tester'] ? ' <span class="chip">مختبِر</span>' : '' ?><?= (int) $u['is_active'] ? '' : ' <span class="chip chip-muted">معطّل</span>' ?></td>
        <td data-label="آخر دخول"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
        <td class="text-end actions">
          <?php if ((int) $u['role_id'] !== 9): ?>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/reset')) ?>" class="d-inline" data-confirm="توليد كلمة مرور جديدة لـ <?= e($u['username']) ?>؟"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="كلمة مرور جديدة"><i class="bi bi-key"></i></button></form>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_tester"><button class="btn btn-sm btn-light" title="مختبِر"><i class="bi bi-bug"></i></button></form>
          <?php endif; ?>
          <?php if ((int) $u['id'] !== $me): ?>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_active"><button class="btn btn-sm btn-light" title="<?= (int) $u['is_active'] ? 'تعطيل' : 'تفعيل' ?>"><i class="bi <?= (int) $u['is_active'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>

<div class="modal fade" id="ownerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form autocomplete="off">
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>مشرف</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <p class="small text-body-secondary">لهذا الحساب كل صلاحيات المالك على كل المدارس.</p>
      <div class="mb-2"><label class="form-label">الاسم الكامل</label><input class="form-control" name="full_name" required maxlength="150"></div>
      <div class="mb-2"><label class="form-label">اسم الدخول</label><input class="form-control" name="username" required dir="ltr"></div>
      <div class="input-group"><input class="form-control" type="password" name="password" id="opw" dir="ltr" autocomplete="new-password" placeholder="كلمة المرور">
        <button type="button" class="btn btn-outline-secondary" data-action="gen-password" data-target="opw"><i class="bi bi-magic"></i></button></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">إنشاء</button></div>
  </form></div>
</div>
