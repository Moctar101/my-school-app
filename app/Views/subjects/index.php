<?php
use App\Models\Curriculum;
$isAdmin = can([1]);
$inPlan = array_map('intval', array_column($plan, 'subject_id'));
$sumCoef = array_sum(array_map(static fn($p) => (float) $p['coefficient'], $plan));
$sumMax = array_sum(array_map(static fn($p) => (float) $p['max_score'], $plan));
?>
<div class="page-head">
  <div>
    <h1>المواد والضوارب</h1>
    <p>لكل مستوى (ولكل شعبة في الثانوي) قائمة مواده. ضوارب الإعدادي والثانوي مأخوذة من جداول البرامج الرسمية، ويمكن تعديلها.</p>
  </div>
</div>

<div class="level-tabs" role="tablist">
  <?php foreach ($levels as $code => $label): ?>
    <a class="year-tab<?= $code === $level ? ' active' : '' ?>" href="<?= e(url('/subjects', ['level' => $code])) ?>" title="<?= e($label) ?>"><?= e(Curriculum::shortLabel($code)) ?></a>
  <?php endforeach; ?>
</div>
<?php if (Curriculum::hasSeries($level)): ?>
<div class="level-tabs">
  <?php foreach (Curriculum::seriesFor($level) as $k => $v): ?>
    <a class="year-tab<?= $k === $series ? ' active' : '' ?>" href="<?= e(url('/subjects', ['level' => $level, 'series' => $k])) ?>"><?= e($v) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid-main-side">
  <section>
    <div class="panel p-0">
      <div class="roll-head">
        <strong><?= e(Curriculum::levelLabel($level, $series)) ?></strong>
        <span class="text-body-secondary small"><?= $primary ? 'مجموع الدرجات القصوى: ' . num($sumMax) : 'مجموع الضوارب: ' . num($sumCoef, fmod($sumCoef, 1.0) == 0.0 ? 0 : 1) . ' · كل مادة من 20' . (Curriculum::isOfficial($level) ? ' · حسب الجداول الرسمية' : '') ?></span>
        <?php if ($isAdmin): ?>
          <span class="ms-auto d-flex flex-wrap gap-1">
          <form method="post" action="<?= e(url('/subjects/template')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="level_code" value="<?= e($level) ?>"><input type="hidden" name="series" value="<?= e((string) $series) ?>">
            <button class="btn btn-sm btn-light" title="يضيف المواد الناقصة فقط"><i class="bi bi-magic"></i> إكمال من القالب</button></form>
          <?php if ($plan): ?>
          <form method="post" action="<?= e(url('/subjects/template')) ?>" data-confirm="إعادة ضوارب ودرجات وترتيب مواد هذا المستوى إلى قيم القالب؟ المواد الإضافية لا تُحذف، والدرجات المسجلة لا تتغير لكن المعدلات ستُحسب بالضوارب الجديدة."><?= csrf_field() ?>
            <input type="hidden" name="level_code" value="<?= e($level) ?>"><input type="hidden" name="series" value="<?= e((string) $series) ?>"><input type="hidden" name="mode" value="reset">
            <button class="btn btn-sm btn-light" title="يعيد القيم الرسمية"><i class="bi bi-arrow-counterclockwise"></i> القيم الرسمية</button></form>
          <?php endif; ?>
          </span>
        <?php endif; ?>
      </div>
      <?php if (!$plan): ?>
        <?php App\Core\View::partial('empty', ['icon' => 'bi-journal-bookmark', 'title' => 'لا مواد لهذا المستوى بعد', 'text' => 'اضغط «إكمال من القالب» لإضافة المواد المعتادة دفعة واحدة.']) ?>
      <?php else: ?>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>#</th><th>المادة</th><th class="num"><?= $primary ? 'الدرجة القصوى' : 'الضارب' ?></th><?php if ($isAdmin): ?><th class="text-end"></th><?php endif; ?></tr></thead>
        <tbody><?php foreach ($plan as $p): ?>
          <tr>
            <td class="num"><?= (int) $p['display_order'] ?></td>
            <td data-label="المادة"><strong><?= e($p['name_ar']) ?></strong><small class="d-block text-body-secondary" dir="ltr"><?= e($p['name_fr'] ?? '') ?></small></td>
            <td data-label="<?= $primary ? 'القصوى' : 'الضارب' ?>" class="num"><span class="coef-badge"><?= $primary ? num($p['max_score']) : num($p['coefficient'], (float) $p['coefficient'] == (int) $p['coefficient'] ? 0 : 1) ?></span></td>
            <?php if ($isAdmin): ?>
            <td class="text-end actions text-nowrap">
              <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#planModal" title="تعديل"
                data-fill="<?= json_attr(['_action' => url('/subjects/plan/' . $p['id']), '_title' => $p['name_ar'] . ' — ' . $level, 'max_score' => (float) $p['max_score'], 'coefficient' => (float) $p['coefficient'], 'display_order' => (int) $p['display_order']]) ?>"><i class="bi bi-pencil"></i></button>
              <form method="post" action="<?= e(url('/subjects/plan/' . $p['id'] . '/delete')) ?>" class="d-inline" data-confirm="إزالة «<?= e($p['name_ar']) ?>» من هذا المستوى؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="إزالة"><i class="bi bi-x-lg"></i></button></form>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php endif; ?>
    </div>

    <?php if ($isAdmin): $available = array_filter($subjects, static fn($s) => !in_array((int) $s['id'], $inPlan, true)); ?>
    <form method="post" action="<?= e(url('/subjects/plan')) ?>" class="panel mt-3 row g-2 align-items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="level_code" value="<?= e($level) ?>"><input type="hidden" name="series" value="<?= e((string) $series) ?>">
      <div class="col-sm-5"><label class="form-label">إضافة مادة لهذا المستوى</label>
        <select class="form-select" name="subject_id" required><option value="">— اختر —</option>
          <?php foreach ($available as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name_ar']) ?></option><?php endforeach; ?></select></div>
      <div class="col-4 col-sm-2"><label class="form-label">القصوى</label><input class="form-control num" type="number" name="max_score" value="20" min="1" max="1000" step="0.5" required></div>
      <div class="col-4 col-sm-2"><label class="form-label">الضارب</label><input class="form-control num" type="number" name="coefficient" value="1" min="0" max="99" step="0.5" required></div>
      <div class="col-4 col-sm-1"><label class="form-label">الترتيب</label><input class="form-control num" type="number" name="display_order" value="<?= count($plan) + 1 ?>" min="0"></div>
      <div class="col-sm-2"><button class="btn btn-primary w-100">إضافة</button></div>
    </form>
    <?php endif; ?>
  </section>

  <aside class="panel">
    <h2 class="h6 fw-bold">كل مواد المدرسة</h2>
    <ul class="list-plain small">
      <?php foreach ($subjects as $s): ?>
        <li class="d-flex justify-content-between gap-2 align-items-center">
          <span><?= e($s['name_ar']) ?> <small class="text-body-secondary">(<?= (int) $s['plans_count'] ?> مستوى)</small></span>
          <?php if ($isAdmin): ?><span class="d-flex gap-1">
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#subjectModal" title="تعديل الاسم"
              data-fill="<?= json_attr(['_action' => url('/subjects/' . $s['id']), '_title' => 'تعديل المادة', 'name_ar' => $s['name_ar'], 'name_fr' => $s['name_fr']]) ?>"><i class="bi bi-pencil"></i></button>
            <?php if ((int) $s['results_count'] === 0): ?><form method="post" action="<?= e(url('/subjects/' . $s['id'] . '/delete')) ?>" data-confirm="حذف المادة «<?= e($s['name_ar']) ?>» من كل المستويات؟"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="حذف"><i class="bi bi-trash"></i></button></form><?php endif; ?>
          </span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($isAdmin): ?>
      <button class="btn btn-sm btn-outline-primary w-100 mt-2" data-bs-toggle="modal" data-bs-target="#subjectModal"
              data-fill="<?= json_attr(['_action' => url('/subjects'), '_title' => 'مادة جديدة']) ?>"><i class="bi bi-plus-lg"></i> مادة جديدة</button>
    <?php endif; ?>
  </aside>
</div>

<div class="modal fade" id="planModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title>المادة</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body row g-2">
      <div class="col-6"><label class="form-label">الدرجة القصوى</label><input class="form-control num" type="number" name="max_score" min="1" max="1000" step="0.5" required></div>
      <div class="col-6"><label class="form-label">الضارب</label><input class="form-control num" type="number" name="coefficient" min="0" max="99" step="0.5" required></div>
      <div class="col-12"><label class="form-label">الترتيب</label><input class="form-control num" type="number" name="display_order" min="0" max="999"></div>
      <p class="small text-body-secondary mb-0">في الأساسي تُستعمل الدرجة القصوى، وفي الإعدادي والثانوي يُستعمل الضارب (الدرجات من 20).</p>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
<div class="modal fade" id="subjectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <input type="hidden" name="level_code" value="<?= e($level) ?>"><input type="hidden" name="series" value="<?= e((string) $series) ?>">
    <div class="modal-header"><h2 class="modal-title h6" data-title>مادة</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button></div>
    <div class="modal-body">
      <div class="mb-2"><label class="form-label">اسم المادة</label><input class="form-control" name="name_ar" required maxlength="100"></div>
      <div><label class="form-label">بالفرنسية (للكشوف)</label><input class="form-control" name="name_fr" maxlength="100" dir="ltr"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button class="btn btn-primary">حفظ</button></div>
  </form></div>
</div>
