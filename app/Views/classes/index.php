<?php
$isAdmin = can([1]);
$sel = null;
foreach ($years as $y) { if ((int) $y['id'] === $yearId) { $sel = $y; } }
?>
<div class="page-head">
  <div>
    <h1>الأقسام والسنوات الدراسية</h1>
    <p>السنة الحالية تحدد الأقسام الظاهرة في كل الصفحات.</p>
  </div>
  <?php if ($isAdmin): ?>
  <div class="page-actions">
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#yearModal"
            data-fill="<?= json_attr(['_action' => url('/years'), '_title' => 'سنة دراسية جديدة', '_new' => 1, 'name' => ((int) date('Y')) . '-' . ((int) date('Y') + 1), 'start_year' => (int) date('Y')]) ?>">
      <i class="bi bi-calendar-plus"></i> سنة جديدة
    </button>
  </div>
  <?php endif; ?>
</div>

<?php if (!$years): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-calendar3', 'title' => 'لا توجد سنة دراسية', 'text' => 'أنشئ السنة الدراسية أولاً ثم أضف أقسامها.']) ?>
<?php else: ?>
<div class="year-tabs" role="tablist">
  <?php foreach ($years as $y): ?>
    <a role="tab" class="year-tab<?= (int) $y['id'] === $yearId ? ' active' : '' ?>" href="<?= e(url('/classes', ['year_id' => $y['id']])) ?>">
      <?= e($y['name']) ?><?php if ((int) $y['id'] === $currentId): ?> <span class="badge text-bg-success">الحالية</span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($sel && $isAdmin): ?>
<div class="year-bar">
  <span><?= (int) $sel['classes_count'] ?> قسم · تبدأ في <?= e(month_name((int) setting('year_start_month', 10))) ?> <?= e($sel['start_year'] ?: '—') ?></span>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ((int) $sel['id'] !== $currentId): ?>
      <form method="post" action="<?= e(url('/years/' . $sel['id'] . '/current')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success">اجعلها السنة الحالية</button></form>
    <?php endif; ?>
    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#yearModal"
            data-fill="<?= json_attr(['_action' => url('/years/' . $sel['id']), '_title' => 'تعديل السنة', 'name' => $sel['name'], 'start_year' => $sel['start_year']]) ?>">
      <i class="bi bi-pencil"></i> تعديل
    </button>
    <?php if ((int) $sel['classes_count'] === 0 && (int) $sel['id'] !== $currentId): ?>
      <form method="post" action="<?= e(url('/years/' . $sel['id'] . '/delete')) ?>" data-confirm="حذف السنة «<?= e($sel['name']) ?>»؟"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid-2 align-start">
  <section class="panel p-0">
    <?php if (!$classes): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => 'لا أقسام في هذه السنة', 'text' => 'أضف الأقسام من النموذج.']) ?>
    <?php else: ?>
    <table class="table align-middle mb-0 table-cards">
      <thead><tr><th>القسم</th><th>التلاميذ</th><th class="text-end">إجراءات</th></tr></thead>
      <tbody>
      <?php foreach ($classes as $c): ?>
        <tr>
          <td data-label="القسم"><strong><?= e($c['name']) ?></strong>
            <small class="d-block <?= $c['level_code'] ? 'text-body-secondary' : 'text-warning' ?>"><?= $c['level_code'] ? e(App\Models\Curriculum::levelLabel($c['level_code'], $c['series'])) : 'حدد المستوى ليعمل الكشف بالمواد الصحيحة' ?></small></td>
          <td data-label="التلاميذ"><a href="<?= e(url('/students', ['class_id' => $c['id']])) ?>"><?= (int) $c['students_count'] ?> تلميذ</a>
            <?php if ($c['monthly_fee'] !== null): ?><small class="d-block text-body-secondary">الرسوم: <?= money($c['monthly_fee']) ?></small><?php endif; ?></td>
          <td class="text-end actions">
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#classModal"
                    data-fill="<?= json_attr(['_action' => url('/classes/' . $c['id']), '_title' => 'تعديل القسم', 'name' => $c['name'], 'level_code' => $c['level_code'] ?: App\Models\Curriculum::guessLevel($c['name']), 'series' => $c['series'], 'monthly_fee' => $c['monthly_fee'] === null ? '' : (int) $c['monthly_fee']]) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> تعديل</span></button>
            <?php if ($isAdmin && (int) $c['students_count'] > 0): ?>
              <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#moveModal"
                      data-fill="<?= json_attr(['_action' => url('/classes/' . $c['id'] . '/move'), '_title' => 'نقل تلاميذ ' . $c['name']]) ?>"><i class="bi bi-box-arrow-left"></i><span class="d-md-none"> نقل</span></button>
            <?php endif; ?>
            <?php if ($isAdmin && (int) $c['students_count'] === 0): ?>
              <form method="post" action="<?= e(url('/classes/' . $c['id'] . '/delete')) ?>" class="d-inline" data-confirm="حذف القسم «<?= e($c['name']) ?>»؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2 class="h6 fw-bold">إضافة قسم إلى <?= e($sel['name'] ?? '') ?></h2>
    <form method="post" action="<?= e(url('/classes')) ?>" class="row g-2" data-class-form>
      <?= csrf_field() ?>
      <input type="hidden" name="school_year_id" value="<?= (int) $yearId ?>">
      <div class="col-sm-6"><label class="form-label">المستوى</label>
        <select class="form-select" name="level_code" required><?php foreach ($levelGroups as $g => $items): ?><optgroup label="<?= e($g) ?>"><?php foreach ($items as $k => $v): ?><option value="<?= e($k) ?>" data-series="<?= e(implode(',', array_keys(App\Models\Curriculum::seriesFor($k)))) ?>"><?= e($v) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="col-sm-6" data-series-field><label class="form-label">الشعبة / المسلك</label>
        <select class="form-select" name="series" aria-label="الشعبة"><?php foreach (App\Models\Curriculum::SERIES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label">اسم القسم</label><input class="form-control" name="name" required maxlength="50" placeholder="مثال: السنة الأولى أ" aria-label="اسم القسم"></div>
      <?php if ($isAdmin): ?><div class="col-12"><label class="form-label">الرسوم الشهرية للقسم (أوقية)</label><input class="form-control num" type="number" min="0" step="1" name="monthly_fee" placeholder="فارغ = الرسوم العامة في الإعدادات"></div><?php endif; ?>
      <div class="col-12"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> إضافة القسم</button></div>
    </form>
    <p class="small text-body-secondary mt-3 mb-0">عند بداية سنة جديدة: أنشئ السنة مع خيار نسخ الأقسام، ثم استعمل زر «نقل» لترحيل تلاميذ كل قسم إلى قسمهم الجديد.</p>
  </section>
</div>
<?php endif; ?>

<!-- نافذة القسم -->
<div class="modal fade" id="classModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>القسم</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body row g-2" data-class-form>
      <div class="col-12"><label class="form-label">اسم القسم</label><input class="form-control" name="name" required maxlength="50"></div>
      <div class="col-sm-6"><label class="form-label">المستوى</label>
        <select class="form-select" name="level_code" required><?php foreach ($levelGroups as $g => $items): ?><optgroup label="<?= e($g) ?>"><?php foreach ($items as $k => $v): ?><option value="<?= e($k) ?>" data-series="<?= e(implode(',', array_keys(App\Models\Curriculum::seriesFor($k)))) ?>"><?= e($v) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="col-sm-6" data-series-field><label class="form-label">الشعبة / المسلك</label>
        <select class="form-select" name="series" aria-label="الشعبة"><?php foreach (App\Models\Curriculum::SERIES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <?php if ($isAdmin): ?><div class="col-12"><label class="form-label">الرسوم الشهرية للقسم (أوقية)</label><input class="form-control num" type="number" min="0" step="1" name="monthly_fee" placeholder="فارغ = الرسوم العامة في الإعدادات"></div><?php endif; ?>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>

<!-- نافذة النقل -->
<div class="modal fade" id="moveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>نقل التلاميذ</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <p class="small text-body-secondary">قسم من <strong>نفس السنة</strong> = نقل (تبقى درجات التلميذ ودفعاته معه).
        قسم من <strong>سنة أخرى</strong> = ترحيل: تسجيل جديد في تلك السنة، ويبقى سجل السنة الماضية كاملاً مع قرار نهاية السنة.</p>
      <label class="form-label">من يُنقل؟</label>
      <select class="form-select mb-2" name="who">
        <option value="all">كل التلاميذ الحاليين</option>
        <option value="passed">الناجحون فقط (قرار «ينتقل» في النتائج السنوية)</option>
        <option value="failed">الراسبون فقط (قرار «يعيد»)</option>
      </select>
      <label class="form-label">القسم الجديد</label>
      <select class="form-select" name="target_class_id" required>
        <option value="">— اختر —</option>
        <?php foreach ($allClasses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?> — <?= e($c['year_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">نقل التلاميذ</button></div>
  </form></div>
</div>

<!-- نافذة السنة -->
<div class="modal fade" id="yearModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>السنة الدراسية</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-7"><label class="form-label">الاسم</label><input class="form-control" name="name" required maxlength="50" placeholder="2026-2027"></div>
        <div class="col-5"><label class="form-label">سنة البداية</label><input class="form-control num" name="start_year" type="number" min="2000" max="2100" required></div>
      </div>
      <div data-only-new>
        <label class="form-label mt-3">نسخ الأقسام من سنة سابقة (اختياري)</label>
        <select class="form-select" name="copy_classes_from"><option value="">لا</option><?php foreach ($years as $y): ?><option value="<?= (int) $y['id'] ?>"><?= e($y['name']) ?></option><?php endforeach; ?></select>
        <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="make_current" value="1" id="mkc"><label class="form-check-label" for="mkc">اجعلها السنة الحالية</label></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
