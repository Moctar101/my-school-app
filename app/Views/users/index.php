<?php $me = user()['id']; ?>
<div class="page-head">
  <div>
    <h1>المستخدمون</h1>
    <p>المدير: كل الصلاحيات · المراقب: التلاميذ والغياب والنتائج والموظفون · المحاسب: الرسوم والمصاريف والرواتب · الأستاذ: غياب حصصه ودرجات مواده فقط.</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"
            data-fill="<?= json_attr(['_action' => url('/users'), '_title' => 'حساب جديد', 'role_id' => 2, 'employee_id' => '', 'is_active' => 1, '_new' => 1]) ?>"><i class="bi bi-person-plus"></i> حساب جديد</button>
  </div>
</div>

<?php $code = (string) (App\Core\Tenant::school()['code'] ?? ''); $link = full_url('/s/' . $code);
$waText = 'رابط الدخول إلى ' . setting('school_name', '') . ":\n" . $link . "\nرمز المدرسة: " . $code . "\nاسم المستخدم وكلمة المرور تأخذهما من الإدارة."; ?>
<section class="panel login-link mb-3">
  <h2 class="h6 fw-bold mb-1"><i class="bi bi-link-45deg"></i> رابط الدخول الخاص بمدرستك</h2>
  <p class="small text-body-secondary mb-2">أرسله لموظفيك: يفتح صفحة الدخول ورمز المدرسة «<b class="num ltr"><?= e($code) ?></b>» مكتوب مسبقاً ومحفوظ على هاتفهم.</p>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <code class="ltr login-link-url" id="loginLink"><?= e($link) ?></code>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="copy" data-text="<?= e($link) ?>" data-done="نُسخ ✓"><i class="bi bi-clipboard"></i> <span>نسخ</span></button>
    <a class="btn btn-sm btn-success" href="<?= e('https://wa.me/?text=' . rawurlencode($waText)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> إرسال عبر واتساب</a>
  </div>
</section>

<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الاسم</th><th>اسم الدخول</th><th>الدور</th><th>آخر دخول</th><th>الحالة</th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
        <td data-label="الاسم"><strong><?= e($u['full_name']) ?></strong><?= (int) $u['id'] === $me ? ' <span class="chip">أنت</span>' : '' ?></td>
        <td data-label="اسم الدخول" dir="ltr" class="text-start num"><?= e($u['username']) ?></td>
        <td data-label="الدور"><?= e(role_label((int) $u['role_id'])) ?><?= $u['employee_name'] ? ' <small class="text-muted">(' . e($u['employee_name']) . ')</small>' : '' ?></td>
        <td data-label="آخر دخول"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
        <td data-label="الحالة"><span class="chip <?= (int) $u['is_active'] ? 'chip-good' : 'chip-muted' ?>"><?= (int) $u['is_active'] ? 'مفعّل' : 'معطّل' ?></span></td>
        <td class="text-end actions">
          <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#userModal" title="تعديل"
                  data-fill="<?= json_attr(['_action' => url('/users/' . $u['id']), '_title' => 'تعديل الحساب', 'username' => $u['username'], 'full_name' => $u['full_name'], 'role_id' => (int) $u['role_id'], 'employee_id' => (int) $u['employee_id'] ?: '', 'is_active' => (int) $u['is_active']]) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> تعديل</span></button>
          <?php if ((int) $u['id'] !== $me): ?>
            <form method="post" action="<?= e(url('/users/' . $u['id'] . '/delete')) ?>" class="d-inline" data-confirm="حذف حساب «<?= e($u['username']) ?>»؟ يُفضّل تعطيله بدل حذفه."><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form autocomplete="off">
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>حساب</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-12"><label class="form-label">الاسم الكامل</label><input class="form-control" name="full_name" required maxlength="150"></div>
        <div class="col-6"><label class="form-label">اسم الدخول</label><input class="form-control" name="username" required dir="ltr" pattern="[A-Za-z0-9_.\-]{3,50}" autocomplete="off"></div>
        <div class="col-6"><label class="form-label">الدور</label><select class="form-select" name="role_id"><option value="1">مدير</option><option value="2">مراقب</option><option value="3">محاسب</option><option value="4">أستاذ</option></select></div>
        <div class="col-12"><label class="form-label">ملف الأستاذ <small class="text-body-secondary">(لدور «أستاذ» فقط)</small></label>
          <select class="form-select" name="employee_id"><option value="">—</option>
            <?php foreach ($teachers as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?><?= $t['username'] ? ' (له حساب)' : '' ?></option><?php endforeach; ?>
          </select>
          <div class="form-text">أضف الأستاذ أولاً في «الموظفون» بوظيفة «مدرس»، ثم أسند له مواده من «الأساتذة والإسناد».</div></div>
        <div class="col-12">
          <label class="form-label">كلمة المرور <small class="text-body-secondary" data-only-edit>(اتركها فارغة للإبقاء على الحالية)</small></label>
          <div class="input-group">
            <input class="form-control" type="password" name="password" id="upw" dir="ltr" autocomplete="new-password" minlength="8">
            <button type="button" class="btn btn-outline-secondary" data-action="gen-password" data-target="upw" title="توليد كلمة مرور قوية"><i class="bi bi-magic"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-action="toggle-password" data-target="upw" aria-label="إظهار"><i class="bi bi-eye"></i></button>
          </div>
          <div class="form-text">8 أحرف على الأقل تجمع حروفاً وأرقاماً. سلّمها للمستخدم شخصياً.</div>
        </div>
        <div class="col-12" data-only-edit><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="uact"><label class="form-check-label" for="uact">الحساب مفعّل</label></div></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
