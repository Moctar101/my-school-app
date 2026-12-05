<?php use App\Models\Curriculum;
$primary = Curriculum::isPrimary($class['level_code'] ?? null);
$fmt = static fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
$lastEval = end($evals);
$filled = 0;
foreach ($existing as $ex) { $filled += count($ex); }
?>
<div class="page-head">
  <div>
    <h1>إدخال الدرجات</h1>
    <p><?= $class && !$primary ? 'المادة كاملة: الفرضان والامتحان لكل التلاميذ، كل درجة من 20.' : 'الأساسي: درجة امتحان الفصل لكل مادة من درجتها القصوى.' ?>
      Enter ينزل إلى التلميذ التالي، ويمكن لصق عمود كامل من Excel. اترك الخانة فارغة لحذف الدرجة.</p>
  </div>
  <?php if (empty($teacher)): ?>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/results', ['class_id' => $class['id'] ?? null, 'term' => $term])) ?>"><i class="bi bi-table"></i> كشف القسم</a></div>
  <?php endif; ?>
</div>

<form class="filters" method="get" action="<?= e(url($action)) ?>">
  <?php if (!empty($teacher)): ?>
  <select name="a" class="form-select" data-autosubmit aria-label="القسم والمادة">
    <?php foreach ($mine as $m): ?><option value="<?= (int) $m['id'] ?>"<?= selected($m['id'], $assign['id'] ?? '') ?>><?= e($m['class_name'] . ' — ' . $m['subject_name']) ?></option><?php endforeach; ?>
  </select>
  <?php else: ?>
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="subject_id" class="form-select" data-autosubmit aria-label="المادة">
    <?php foreach ($plan as $s): ?><option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $subject['id'] ?? '') ?>><?= e($s['name_ar']) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
  <select name="term" class="form-select" data-autosubmit aria-label="الفصل">
    <?php foreach ($terms as $t => $tl): ?><option value="<?= (int) $t ?>"<?= selected($t, $term) ?>>الفصل <?= e($tl) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if (!$class): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => !empty($teacher) ? 'لا إسنادات لك بعد' : 'لا أقسام', 'text' => !empty($teacher) ? 'يسند لك المدير أقسامك ومواد كل قسم.' : '']) ?>
<?php elseif (!$plan || !$subject): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-journal-bookmark', 'title' => 'لا مواد لهذا القسم']) ?>
<?php elseif (!$students): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-people', 'title' => 'لا تلاميذ في هذا القسم']) ?>
<?php else: ?>
<?php if (!empty($lockInfo)): ?>
  <div class="alert alert-<?= $locked ? 'danger' : 'info' ?> d-flex gap-2 align-items-start"><i class="bi bi-<?= $locked ? 'lock-fill' : 'unlock' ?>"></i><div><?= e($lockInfo) ?></div></div>
<?php endif; ?>
<form method="post" action="<?= e(url($action)) ?>" class="grades" data-grades
      data-draft-key="grades:<?= (int) sid() ?>:<?= (int) $class['id'] ?>:<?= (int) $subject['id'] ?>:<?= (int) $term ?>"
      data-weight="<?= e((string) max(0.0, (float) App\Core\Settings::get('comp_weight', 2))) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>">
  <input type="hidden" name="term" value="<?= e($term) ?>">
  <div class="roll-head">
    <strong><?= e($subject['name_ar']) ?></strong> · <?= e($class['name']) ?> · الفصل <?= e(term_label($term)) ?>
    · الدرجة من <b class="num"><?= num($max) ?></b>
    <?php if (!$primary): ?> · الضارب <span class="coef-badge num"><?= num($subject['coefficient'], 1) ?></span><?php endif; ?>
  </div>
  <div class="draft-banner" data-draft-banner hidden>
    <i class="bi bi-cloud-slash"></i>
    <span>توجد مسودة غير محفوظة لهذه المادة من <bdi data-draft-time></bdi>.</span>
    <button type="button" class="btn btn-sm btn-primary" data-draft-restore>استرجاعها</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-draft-discard>تجاهلها</button>
  </div>
  <div class="grade-table-wrap">
    <table class="grade-table<?= $primary ? ' is-primary' : '' ?>">
      <thead>
        <tr>
          <th class="gt-num">#</th>
          <th class="gt-name">التلميذ</th>
          <?php foreach ($evals as $ev): ?><th class="gt-score"><?= e($primary ? 'الدرجة' : ['فرض1' => 'ف1', 'فرض2' => 'ف2', 'امتحان' => 'امتحان'][$ev] ?? $ev) ?></th><?php endforeach; ?>
          <?php if (!$primary): ?><th class="gt-avg">المعدل</th><?php endif; ?>
          <th class="gt-note">ملاحظة</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($students as $i => $s): $enr = (int) $s['enrollment_id']; $ex = $existing[$enr] ?? []; ?>
        <tr data-row>
          <td class="gt-num num"><?= $i + 1 ?></td>
          <th class="gt-name" scope="row"><?= e($s['full_name']) ?></th>
          <?php foreach ($evals as $c => $ev): ?>
          <td class="gt-score"><input class="form-control grade-input num" name="score[<?= e($ev) ?>][<?= $enr ?>]" inputmode="decimal"
              data-max="<?= e($max) ?>" data-eval="<?= e($ev) ?>" data-col="<?= $c ?>" value="<?= e($fmt($ex[$ev]['score'] ?? null)) ?>" autocomplete="off"
              aria-label="<?= e($s['full_name'] . ' — ' . Curriculum::evalLabel($ev)) ?>"<?= $locked ? ' disabled' : '' ?>></td>
          <?php endforeach; ?>
          <?php if (!$primary): ?><td class="gt-avg num" data-avg></td><?php endif; ?>
          <td class="gt-note"><input class="form-control form-control-sm grade-note" name="note[<?= $enr ?>]" maxlength="255" placeholder="ملاحظة"
              value="<?= e($ex[$lastEval]['note'] ?? '') ?>" aria-label="<?= e('ملاحظة ' . $s['full_name']) ?>"<?= $locked ? ' disabled' : '' ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="sticky-bar">
    <span><b data-filled-count><?= $filled ?></b> / <?= count($students) * count($evals) ?> مُدخلة <small class="text-muted" data-draft-state></small></span>
    <?php if (!$locked): ?>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-outline-primary">حفظ</button>
      <button type="submit" name="next" value="1" class="btn btn-primary"><?= !empty($teacher) ? 'حفظ والتالي' : 'حفظ والمادة التالية' ?> <i class="bi bi-arrow-left"></i></button>
    </div>
    <?php endif; ?>
  </div>
</form>
<?php endif; ?>
