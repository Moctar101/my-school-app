<?php
$roles = ['teacher' => 'مدرس', 'admin' => 'إداري', 'accountant' => 'محاسب', 'staff' => 'عامل', 'other' => 'أخرى'];
$fields = ['full_name', 'phone', 'role', 'level', 'specialty', 'status', 'hire_date'];
if ($showSalary) { $fields[] = 'salary_type'; $fields[] = 'salary_amount'; }
?>
<div class="page-head">
  <div>
    <h1>الموظفون</h1>
    <p><?= count($rows) ?> موظف<?php if ($showSalary): ?> · كتلة الرواتب الشهرية للنشطين <strong><?= money($monthlyTotal) ?></strong><?php endif; ?></p>
  </div>
  <div class="page-actions">
    <?php if ($showSalary): ?><a class="btn btn-outline-secondary" href="<?= e(url('/employees/export')) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> تصدير</span></a>
      <a class="btn btn-outline-secondary" href="<?= e(url('/employees/import')) ?>"><i class="bi bi-file-earmark-arrow-up"></i><span class="d-none d-sm-inline"> استيراد</span></a><?php endif; ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal"
            data-fill="<?= json_attr(['_action' => url('/employees'), '_title' => 'موظف جديد', 'status' => 'active', 'role' => 'teacher', 'salary_type' => 'monthly', 'hire_date' => today()]) ?>"><i class="bi bi-person-plus"></i> إضافة موظف</button>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/employees')) ?>">
  <select name="role" class="form-select" data-autosubmit aria-label="الوظيفة">
    <option value="">كل الوظائف</option>
    <?php foreach ($roles as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $role) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="الحالة">
    <option value="">كل الحالات</option>
    <option value="active"<?= selected('active', $status) ?>>نشط</option>
    <option value="inactive"<?= selected('inactive', $status) ?>>مؤرشف</option>
  </select>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => 'لا موظفين']) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الموظف</th><th>الوظيفة</th><th>الهاتف</th><?php if ($showSalary): ?><th class="num">الراتب</th><?php endif; ?><th>الحالة</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] !== 'active' ? 'row-muted' : '' ?>">
        <td data-label="الموظف"><strong><?= e($r['full_name']) ?></strong><?php if ($r['hire_date']): ?><small class="d-block text-body-secondary">منذ <?= e(date_ar($r['hire_date'])) ?></small><?php endif; ?></td>
        <td data-label="الوظيفة"><?= e($roles[$r['role']] ?? $r['role']) ?><?= $r['specialty'] ? ' · ' . e($r['specialty']) : '' ?><?= $r['level'] ? ' · ' . e($r['level']) : '' ?></td>
        <td data-label="الهاتف"><?php if ($r['phone']): ?><a class="num" href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><?php else: ?>—<?php endif; ?></td>
        <?php if ($showSalary): ?><td data-label="الراتب" class="num"><?= money($r['salary_amount'], false) ?><small class="d-block text-body-secondary"><?= $r['salary_type'] === 'hourly' ? 'للساعة' : 'شهرياً' ?></small></td><?php endif; ?>
        <td data-label="الحالة"><span class="chip <?= $r['status'] === 'active' ? 'chip-good' : 'chip-muted' ?>"><?= $r['status'] === 'active' ? 'نشط' : 'مؤرشف' ?></span></td>
        <td class="text-end actions">
          <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#employeeModal" title="تعديل"
                  data-fill="<?= json_attr(['_action' => url('/employees/' . $r['id']), '_title' => 'تعديل الموظف'] + array_intersect_key($r, array_flip($fields))) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> تعديل</span></button>
          <?php if (can([1])): ?>
            <form method="post" action="<?= e(url('/employees/' . $r['id'] . '/delete')) ?>" class="d-inline" data-confirm="حذف الموظف «<?= e($r['full_name']) ?>»؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg"><form class="modal-content" method="post" data-modal-form data-employee-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>موظف</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">الاسم الكامل</label><input class="form-control" name="full_name" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label">الهاتف</label><input class="form-control num" name="phone" type="tel" maxlength="13" dir="ltr"></div>
        <div class="col-md-4"><label class="form-label">الوظيفة</label><select class="form-select" name="role" required><?php foreach ($roles as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4" data-teacher-only><label class="form-label">المستوى</label><input class="form-control" name="level" maxlength="50" placeholder="مثال: السنة الثالثة"></div>
        <div class="col-md-4" data-teacher-only><label class="form-label">التخصص</label><input class="form-control" name="specialty" maxlength="100" placeholder="عربي، فرنسي، مزدوج…"></div>
        <?php if ($showSalary): ?>
        <div class="col-md-4"><label class="form-label">نوع الراتب</label><select class="form-select" name="salary_type"><option value="monthly">شهري</option><option value="hourly">بالساعة</option></select></div>
        <div class="col-md-4"><label class="form-label">قيمة الراتب</label><input class="form-control num" type="number" name="salary_amount" min="0" step="1" required></div>
        <?php endif; ?>
        <div class="col-md-4"><label class="form-label">تاريخ التوظيف</label><input class="form-control" type="date" name="hire_date"></div>
        <div class="col-md-4"><label class="form-label">الحالة</label><select class="form-select" name="status"><option value="active">نشط</option><option value="inactive">غير نشط</option></select></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
