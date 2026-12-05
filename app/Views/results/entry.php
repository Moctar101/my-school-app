<?php use App\Models\Curriculum; ?>
<div class="page-head">
  <div>
    <h1>إدخال الدرجات</h1>
    <p><?= $class && !Curriculum::isPrimary($class['level_code']) ? 'الإعدادي والثانوي: فرضان وامتحان لكل فصل، كل درجة من 20.' : 'الأساسي: درجة امتحان الفصل لكل مادة من درجتها القصوى.' ?> اترك الخانة فارغة لحذف الدرجة.</p>
  </div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/results', ['class_id' => $class['id'] ?? null, 'term' => $term])) ?>"><i class="bi bi-table"></i> كشف القسم</a></div>
</div>

<form class="filters" method="get" action="<?= e(url('/results/entry')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="subject_id" class="form-select" data-autosubmit aria-label="المادة">
    <?php foreach ($plan as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $subject['id'] ?? '') ?>><?= e($s['name_ar']) ?></option><?php endforeach; ?>
  </select>
  <select name="term" class="form-select" data-autosubmit aria-label="الفصل">
    <?php foreach ($terms as $t => $tl): ?><option value="<?= (int) $t ?>"<?= selected($t, $term) ?>>الفصل <?= e($tl) ?></option><?php endforeach; ?>
  </select>
  <?php if (count($evals) > 1): ?>
  <select name="eval" class="form-select" data-autosubmit aria-label="التقييم">
    <?php foreach ($evals as $ev): ?><option value="<?= e($ev) ?>"<?= selected($ev, $eval) ?>><?= e(Curriculum::evalLabel($ev)) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
</form>

<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => 'لا أقسام', 'actionUrl' => url('/classes'), 'actionLabel' => 'الأقسام']) ?>
<?php elseif (!$plan): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-journal-bookmark', 'title' => 'لا مواد لهذا المستوى', 'text' => 'حدد مستوى القسم ثم طبّق قالب المواد.', 'actionUrl' => url('/subjects', ['level' => $class['level_code']]), 'actionLabel' => 'المواد والضوارب']) ?>
<?php elseif (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => 'لا تلاميذ في هذا القسم']) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/results/entry')) ?>" class="grades" data-grades>
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>">
  <input type="hidden" name="term" value="<?= e($term) ?>">
  <input type="hidden" name="eval" value="<?= e($eval) ?>">
  <div class="roll-head">
    <strong><?= e($subject['name_ar']) ?></strong> · <?= e($class['name']) ?> · الفصل <?= e(term_label($term)) ?> · <?= e(Curriculum::evalLabel($eval)) ?>
    · الدرجة من <b class="num"><?= num($max) ?></b>
    <?php if (!Curriculum::isPrimary($class['level_code'])): ?> · الضارب <span class="coef-badge num"><?= num($subject['coefficient'], 1) ?></span><?php endif; ?>
  </div>
  <ul class="grade-list">
    <?php foreach ($students as $i => $s): $ex = $existing[(int) $s['enrollment_id']] ?? null; ?>
      <li>
        <span class="roll-num num"><?= $i + 1 ?></span>
        <label class="grade-name" for="sc<?= (int) $s['id'] ?>"><?= e($s['full_name']) ?></label>
        <input id="sc<?= (int) $s['id'] ?>" class="form-control grade-input num" name="score[<?= (int) $s['enrollment_id'] ?>]" inputmode="decimal"
               data-max="<?= e($max) ?>" value="<?= $ex ? e(rtrim(rtrim(number_format((float) $ex['score'], 2, '.', ''), '0'), '.')) : '' ?>" autocomplete="off">
        <input class="form-control form-control-sm grade-note" name="note[<?= (int) $s['enrollment_id'] ?>]" maxlength="255" placeholder="ملاحظة" value="<?= e($ex['note'] ?? '') ?>" aria-label="ملاحظة">
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sticky-bar">
    <span><b data-filled-count><?= count($existing) ?></b> / <?= count($students) ?> مُدخلة</span>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-outline-primary">حفظ</button>
      <button type="submit" name="next" value="1" class="btn btn-primary">حفظ والمادة التالية <i class="bi bi-arrow-left"></i></button>
    </div>
  </div>
</form>
<?php endif; ?>
