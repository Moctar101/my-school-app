<div class="page-head">
  <div>
    <h1>مرحباً <?= e($me['full_name']) ?></h1>
    <p>أقسامك ومواد كل قسم. اختر «الغياب» في بداية الحصة، و«الدرجات» لإدخال الفروض والامتحان.</p>
  </div>
</div>

<?php if (!$byClass): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-easel', 'title' => 'لا إسنادات لك بعد', 'text' => 'يسند لك مدير المدرسة أقسامك ومواد كل قسم.']) ?>
<?php else: ?>
<div class="teacher-grid">
  <?php foreach ($byClass as $classId => $c): ?>
    <section class="panel teacher-card">
      <h2 class="h6"><i class="bi bi-people"></i> <?= e($c['name']) ?> <small class="text-muted num">(<?= (int) $c['count'] ?>)</small></h2>
      <ul class="teacher-subjects">
        <?php foreach ($c['subjects'] as $a): ?>
          <li>
            <span class="fw-semibold"><?= e($a['subject_name']) ?></span>
            <span class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/teacher/attendance', ['a' => $a['id']])) ?>"><i class="bi bi-calendar2-check"></i> الغياب</a>
              <a class="btn btn-sm btn-primary" href="<?= e(url('/teacher/grades', ['a' => $a['id']])) ?>"><i class="bi bi-pencil-square"></i> الدرجات</a>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3 mt-1">
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6"><i class="bi bi-calendar-day"></i> حصص اليوم المسجّلة</h2>
      <?php if (!$today): ?>
        <p class="text-muted small mb-0">لم تسجّل أي حصة اليوم.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0 small">
          <?php foreach ($today as $t): ?>
            <li class="py-1 border-bottom"><b><?= e($t['period']) ?></b> · <?= e($t['class_name']) ?><?= $t['subject_name'] ? ' · ' . e($t['subject_name']) : '' ?>
              — <span class="text-danger num"><?= (int) $t['absent'] ?></span> غائب<?= (int) $t['late'] ? '، <span class="num">' . (int) $t['late'] . '</span> متأخر' : '' ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6"><i class="bi bi-lock"></i> آجال إدخال النقاط</h2>
      <ul class="list-unstyled mb-0 small">
        <?php foreach ($locks as $t => $d): ?>
          <li class="py-1">الفصل <?= e(term_label($t)) ?>:
            <?php if ($d === null): ?><span class="text-muted">مفتوح</span>
            <?php elseif (today() > $d): ?><span class="chip chip-muted"><i class="bi bi-lock-fill"></i> مقفل منذ <?= e(date_ar($d)) ?></span>
            <?php else: ?><span class="chip chip-good">حتى <?= e(date_ar($d)) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
