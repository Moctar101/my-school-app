<?php
$labels = ['active' => 'مفعّلة', 'pending' => 'قيد المراجعة', 'suspended' => 'موقوفة', 'readonly' => 'انتهى الاشتراك (قراءة وتصدير فقط)', 'expired' => 'انتهى الاشتراك (مقفلة)'];
$suggest = date('Y-m-d', strtotime('+3 months', strtotime(max(today(), (string) ($until ?? today())))));
?>
<a class="back-link" href="<?= e(url('/platform/schools')) ?>"><i class="bi bi-arrow-right"></i> المدارس</a>
<section class="profile">
  <span class="avatar xl"><?= e(initials($s['name'])) ?></span>
  <div class="profile-main">
    <h1><?= e($s['name']) ?></h1>
    <p>
      <span class="chip"><span class="status-dot st-<?= e($state) ?>"></span><?= e($labels[$state] ?? $state) ?></span>
      <span class="chip"><?= e(App\Models\Curriculum::STAGES[$s['stage']] ?? '') ?></span>
      <?php if ((int) $s['is_exempt']): ?><span class="chip chip-good">معفاة من الاشتراك</span><?php endif; ?>
      <span class="chip num">#<?= (int) $s['id'] ?></span>
      <span class="chip num ltr" title="رمز الدخول"><i class="bi bi-key"></i> <?= e($s['code']) ?></span>
    </p>
  </div>
  <div class="profile-actions">
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/enter')) ?>"><?= csrf_field() ?><button class="btn btn-light"><i class="bi bi-box-arrow-in-left"></i> الدخول للدعم الفني</button></form>
    <?php if ($s['status'] !== 'active'): ?>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/activate')) ?>"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> تفعيل (<?= (int) $trialDays ?> يوماً تجربة)</button></form>
    <?php else: ?>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/suspend')) ?>" data-confirm="إيقاف «<?= e($s['name']) ?>»؟ لن يتمكن مستخدموها من الدخول حتى إعادة التفعيل."><?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-pause-circle"></i> إيقاف</button></form>
    <?php endif; ?>
  </div>
</section>

<?php if ($demoPassword !== null): ?>
  <div class="alert alert-info mt-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div><b>مدرسة عرض</b> — بيانات وهمية. الدخول: رمز المدرسة <b class="num ltr"><?= e($s['code']) ?></b>،
      الحسابات <span class="num ltr">admin</span> / <span class="num ltr">surv</span> / <span class="num ltr">compta</span> / <span class="num ltr">prof1</span>…،
      كلمة المرور <b class="num ltr"><?= e($demoPassword) ?></b></div>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/demo-reset')) ?>" data-confirm="إعادة مدرسة العرض إلى حالتها الأولى؟ كل ما أُضيف أو عُدّل فيها يُحذف.">
      <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> إعادة التعيين</button>
    </form>
  </div>
<?php endif; ?>

<div class="kpis mt-3">
  <?php foreach ($stats as $k => $v): ?><div class="kpi"><span class="kpi-label"><?= e($k) ?></span><span class="kpi-value"><?= num($v) ?></span></div><?php endforeach; ?>
</div>

<div class="grid-2 align-start">
  <section class="panel">
    <header class="panel-head"><h2>الاشتراك</h2>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/exempt')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= (int) $s['is_exempt'] ? 'إلغاء الإعفاء' : 'إعفاء من الاشتراك' ?></button></form>
    </header>
    <dl class="facts mb-3">
      <div><dt>الفترة التجريبية حتى</dt><dd class="num"><?= e($s['trial_ends'] ?: '—') ?></dd></div>
      <div><dt>مدفوع حتى</dt><dd class="num"><?= e($s['paid_until'] ?: '—') ?></dd></div>
      <div><dt>صالحة حتى</dt><dd class="num"><?= $until === null ? 'غير محدود' : e($until) . ($daysLeft !== null ? ' (' . (int) $daysLeft . ' يوم)' : '') ?></dd></div>
    </dl>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/subscription')) ?>" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-6"><label class="form-label">المبلغ المدفوع</label><input class="form-control num" type="number" name="amount" min="0" required></div>
      <div class="col-6"><label class="form-label">تاريخ الدفع</label><input class="form-control" type="date" name="paid_at" value="<?= e(today()) ?>" required></div>
      <div class="col-6"><label class="form-label">صالح حتى</label><input class="form-control" type="date" name="until" value="<?= e($suggest) ?>" required></div>
      <div class="col-6"><label class="form-label">الطريقة</label><input class="form-control" name="method" maxlength="40" placeholder="نقداً، بنكيلي، مصرفي…"></div>
      <div class="col-12"><input class="form-control" name="note" maxlength="255" placeholder="ملاحظة (اختياري)"></div>
      <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-plus-circle"></i> تسجيل الدفع وتمديد الصلاحية</button></div>
    </form>
    <?php if ($subs): ?>
      <table class="table table-sm mt-3 mb-0">
        <thead><tr><th>الدفع</th><th>حتى</th><th class="num">المبلغ</th><th></th></tr></thead>
        <tbody><?php foreach ($subs as $b): ?>
          <tr><td class="num"><?= e($b['paid_at']) ?></td><td class="num"><?= e($b['period_to']) ?></td><td class="num"><?= money($b['amount'], false) ?></td>
            <td class="text-end"><form method="post" action="<?= e(url('/platform/subscriptions/' . $b['id'] . '/delete')) ?>" data-confirm="حذف هذه الدفعة؟ سيُعاد حساب تاريخ الصلاحية."><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form></td></tr>
        <?php endforeach; ?></tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <header class="panel-head"><h2>بيانات المدرسة</h2></header>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'])) ?>" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-12"><label class="form-label">الاسم</label><input class="form-control" name="name" required maxlength="150" value="<?= e($s['name']) ?>"></div>
      <div class="col-12"><label class="form-label">رمز المدرسة (للدخول)</label><input class="form-control num" name="code" required maxlength="20" dir="ltr" pattern="[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]" value="<?= e($s['code']) ?>">
        <div class="form-text">تغييره يتطلب إبلاغ مستخدمي المدرسة بالرمز الجديد.</div></div>
      <div class="col-12"><label class="form-label">الاسم بالفرنسية</label><input class="form-control" name="name_fr" dir="ltr" maxlength="150" value="<?= e($s['name_fr']) ?>"></div>
      <div class="col-6"><label class="form-label">المدينة</label><input class="form-control" name="city" maxlength="80" value="<?= e($s['city']) ?>"></div>
      <div class="col-6"><label class="form-label">الهاتف</label><input class="form-control num" name="phone" maxlength="40" dir="ltr" value="<?= e($s['phone']) ?>"></div>
      <div class="col-6"><label class="form-label">البريد</label><input class="form-control" name="email" maxlength="120" dir="ltr" value="<?= e($s['email']) ?>"></div>
      <div class="col-6"><label class="form-label">المرحلة</label><select class="form-select" name="stage"><?php foreach (App\Models\Curriculum::STAGES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $s['stage']) ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label">ملاحظات داخلية</label><textarea class="form-control" name="notes" rows="2" maxlength="2000"><?= e($s['notes']) ?></textarea></div>
      <div class="col-12"><button class="btn btn-outline-primary">حفظ</button></div>
    </form>
  </section>

  <section class="panel p-0">
    <h2 class="h6 fw-bold p-3 mb-0">المستخدمون</h2>
    <table class="table align-middle mb-0 table-cards">
      <thead><tr><th>الحساب</th><th>الدور</th><th>آخر دخول</th><th class="text-end"></th></tr></thead>
      <tbody><?php foreach ($users as $u): ?>
        <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
          <td data-label="الحساب"><strong><?= e($u['full_name']) ?></strong><small class="d-block num" dir="ltr"><?= e($u['username']) ?></small></td>
          <td data-label="الدور"><?= e(role_label((int) $u['role_id'])) ?><?= (int) $u['is_tester'] ? ' <span class="chip">مختبِر</span>' : '' ?></td>
          <td data-label="آخر دخول"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
          <td class="text-end actions">
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/reset')) ?>" class="d-inline" data-confirm="توليد كلمة مرور جديدة لـ <?= e($u['username']) ?>؟"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="كلمة مرور جديدة"><i class="bi bi-key"></i></button></form>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_active"><button class="btn btn-sm btn-light" title="<?= (int) $u['is_active'] ? 'تعطيل' : 'تفعيل' ?>"><i class="bi <?= (int) $u['is_active'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
  </section>

  <section class="panel">
    <header class="panel-head"><h2>آخر النشاط</h2><a class="small" href="<?= e(url('/platform/audit', ['school_id' => $s['id']])) ?>">الكل</a></header>
    <?php if (!$activity): ?><p class="text-body-secondary mb-0">لا نشاط.</p><?php else: ?>
    <ul class="list-plain small">
      <?php foreach ($activity as $a): ?><li><span class="num"><?= e($a['created_at']) ?></span> · <?= e($a['full_name'] ?? '—') ?> · <?= e(App\Core\Audit::LABELS[$a['action']] ?? $a['action']) ?> <?= e(App\Core\Audit::ENTITIES[$a['entity']] ?? $a['entity']) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel mt-3">
  <h2 class="h6 fw-bold"><i class="bi bi-arrow-counterclockwise"></i> استرجاع نسخة احتياطية</h2>
  <p class="small text-muted">ارفع ملف النسخة (zip أو json.gz) الذي نزّله مدير هذه المدرسة. ستظهر معاينة قبل أي تغيير، والاسترجاع لا يقبل إلا نسخة هذه المدرسة ولا يمس غيرها.</p>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/backup')) ?>" enctype="multipart/form-data" class="d-flex gap-2 flex-wrap">
    <?= csrf_field() ?>
    <input class="form-control w-auto" type="file" name="file" accept=".zip,.gz,.json,application/zip,application/gzip" required>
    <button class="btn btn-outline-primary"><i class="bi bi-eye"></i> معاينة</button>
  </form>
</section>

<?php if ((int) array_values($stats)[0] === 0): ?>
<section class="panel danger-zone mt-3">
  <h2 class="h6 fw-bold text-danger">حذف المدرسة نهائياً</h2>
  <p class="small text-body-secondary">متاح فقط لمدرسة بلا تلاميذ. اكتب اسم المدرسة للتأكيد.</p>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/delete')) ?>" class="d-flex gap-2 flex-wrap" data-confirm="حذف المدرسة وكل بياناتها نهائياً؟">
    <?= csrf_field() ?>
    <input class="form-control w-auto flex-grow-1" name="confirm_name" placeholder="<?= e($s['name']) ?>" required>
    <button class="btn btn-outline-danger">حذف نهائي</button>
  </form>
</section>
<?php endif; ?>
