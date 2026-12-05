<?php
$age = $s['birth_date'] ? (int) ((time() - strtotime($s['birth_date'])) / (365.25 * 86400)) : null;
$tabs = ['info' => 'البيانات'];
if (isset($paid)) { $tabs['fees'] = 'الرسوم'; }
if (isset($absences)) { $tabs['abs'] = 'الغياب (' . count($absences) . ')'; $tabs['res'] = 'النتائج'; }
?>
<a class="back-link" href="<?= e(url('/students', ['class_id' => $s['class_id']])) ?>"><i class="bi bi-arrow-right"></i> تلاميذ <?= e($s['class_name']) ?></a>

<section class="profile">
  <div class="profile-photo">
    <?php if ($s['photo']): ?>
      <img src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="صورة <?= e($s['full_name']) ?>">
    <?php else: ?>
      <span class="avatar xl <?= $s['gender'] === 'female' ? 'f' : '' ?>"><?= e(initials($s['full_name'])) ?></span>
    <?php endif; ?>
  </div>
  <div class="profile-main">
    <h1><?= e($s['full_name']) ?></h1>
    <p>
      <span class="chip"><?= e($s['class_name']) ?></span>
      <span class="chip num">رقم <?= e($s['school_number']) ?></span>
      <span class="chip <?= $s['status'] === 'active' ? 'chip-good' : 'chip-muted' ?>"><?= $s['status'] === 'active' ? 'نشط' : 'غير نشط' ?></span>
    </p>
  </div>
  <div class="profile-actions">
    <?php if (can([1, 2])): ?>
      <a class="btn btn-light" href="<?= e(url('/students/' . $s['id'] . '/edit')) ?>"><i class="bi bi-pencil"></i> تعديل</a>
      <a class="btn btn-light" href="<?= e(url('/results/transcript/' . $s['id'])) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text"></i> كشف الدرجات</a>
      <?php if (can([1])): ?><a class="btn btn-light" href="<?= e(url('/results/log', ['student_id' => $s['id']])) ?>"><i class="bi bi-clock-history"></i> سجل النقاط</a><?php endif; ?>
      <a class="btn btn-light" href="<?= e(url('/attendance/notice/' . $s['id'])) ?>" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> إشعار غياب</a>
    <?php endif; ?>
    <?php if (can([1, 3])): ?>
      <a class="btn btn-light" href="<?= e(url('/students/' . $s['id'] . '/statement')) ?>" target="_blank" rel="noopener"><i class="bi bi-journal-text"></i> كشف الحساب</a>
    <?php endif; ?>
    <?php if ($wa = wa_link($s['guardian_phone'], 'السلام عليكم ' . ($s['guardian_name'] ?: '') . '، ')): ?>
      <a class="btn btn-whatsapp" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> مراسلة الوكيل</a>
    <?php endif; ?>
    <?php if (can([1, 3])): ?>
      <a class="btn btn-primary" href="<?= e(url('/payments/create', ['student_id' => $s['id']])) ?>"><i class="bi bi-cash-coin"></i> تسجيل دفعة</a>
    <?php endif; ?>
    <?php if (can([1])): ?>
      <form method="post" action="<?= e(url('/students/' . $s['id'] . '/delete')) ?>" data-confirm="حذف التلميذ «<?= e($s['full_name']) ?>» نهائياً مع غيابه ونتائجه؟ لا يمكن التراجع.">
        <?= csrf_field() ?>
        <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash"></i> حذف</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<ul class="nav nav-tabs mt-3" role="tablist">
  <?php $first = true; foreach ($tabs as $id => $label): ?>
    <li class="nav-item" role="presentation">
      <button class="nav-link<?= $first ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= e($id) ?>" type="button" role="tab"><?= e($label) ?></button>
    </li>
  <?php $first = false; endforeach; ?>
</ul>

<div class="tab-content panel tab-panel">
  <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
    <dl class="facts">
      <div><dt>الجنس</dt><dd><?= e(gender_label($s['gender'])) ?></dd></div>
      <div><dt>تاريخ الميلاد</dt><dd><?= e(date_ar($s['birth_date'])) ?><?= $age ? ' (' . $age . ' سنوات)' : '' ?></dd></div>
      <div><dt>الرقم الوطني</dt><dd class="num"><?= e($s['national_id'] ?: '—') ?></dd></div>
      <div><dt>السنة الدراسية</dt><dd><?= e($s['year_name'] ?? '—') ?></dd></div>
      <div><dt>الوكيل</dt><dd><?= e($s['guardian_name'] ?: '—') ?></dd></div>
      <div><dt>هاتف الوكيل</dt><dd><?php if ($s['guardian_phone']): ?><a class="num" href="tel:<?= e($s['guardian_phone']) ?>"><?= e($s['guardian_phone']) ?></a><?php else: ?>—<?php endif; ?></dd></div>
      <div><dt>تاريخ التسجيل</dt><dd><?= e(date_ar($s['registration_date'])) ?></dd></div>
    </dl>
  </div>

  <?php if (isset($paid)): ?>
  <div class="tab-pane fade" id="tab-fees" role="tabpanel">
    <?php
    $due = App\Models\Fee::due($s);
    $sum = array_sum(array_map(static fn($p) => (float) $p['amount'], $paid));
    $full = 0;
    foreach ($months as $m) {
        if (in_array(App\Models\Fee::status($due, (float) ($paid[$m['period']]['amount'] ?? 0)), ['paid', 'exempt'], true)) { $full++; }
    } ?>
    <p class="mb-3">الرسوم الشهرية: <strong><?= $due === null ? 'غير محددة' : ($due > 0 ? money($due) : 'معفى') ?></strong><?= $s['fee_note'] ? ' (' . e($s['fee_note']) . ')' : '' ?>
      · مكتمل <strong><?= $full ?></strong> من <?= count($months) ?> أشهر · المدفوع <strong><?= money($sum) ?></strong></p>
    <div class="month-grid">
      <?php foreach ($months as $m): $p = $paid[$m['period']] ?? null; $st = App\Models\Fee::status($due, (float) ($p['amount'] ?? 0)); ?>
        <?php if ($st === 'paid' || $st === 'exempt'): ?>
          <a class="month paid" href="<?= e($p ? url('/students/' . $s['id'] . '/statement') : '#') ?>" target="_blank" rel="noopener">
            <span><?= e($m['short']) ?></span><small><?= $st === 'exempt' ? 'معفى' : money($p['amount'], false) ?></small>
          </a>
        <?php else: ?>
          <a class="month due" href="<?= e(url('/payments/create', ['student_id' => $s['id'], 'period' => $m['period']])) ?>">
            <span><?= e($m['short']) ?></span><small><?= $st === 'partial' ? 'جزئي: ' . money($p['amount'], false) : 'غير مدفوع' ?></small>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (isset($absences)): ?>
  <div class="tab-pane fade" id="tab-abs" role="tabpanel">
    <?php if (!$absences): ?>
      <p class="text-body-secondary mb-0">لا غياب مسجل لهذا التلميذ.</p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($absences as $a): ?>
          <li><strong><?= e(weekday_ar($a['date'])) ?> <?= e(date_ar($a['date'])) ?></strong> · <?= e($a['period']) ?><?= !empty($a['subject_name']) ? ' (' . e($a['subject_name']) . ')' : '' ?>
            · <span class="chip"><?= e(App\Controllers\AttendanceController::STATUSES[$a['status'] ?? 'absent'] ?? '') ?></span><?= $a['note'] ? ' — ' . e($a['note']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="tab-pane fade" id="tab-res" role="tabpanel">
    <?php if (!$resultsByTerm): ?>
      <p class="text-body-secondary mb-0">لا نتائج مسجلة في هذه السنة.</p>
    <?php else: ?>
      <?php foreach ($resultsByTerm as $term => $rows): ?>
        <h3 class="h6 fw-bold mt-2">الفصل <?= e($term) ?></h3>
        <table class="table table-sm mb-3">
          <thead><tr><th>المادة</th><th>التقييم</th><th class="num">الدرجة</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['name_ar']) ?></td><td><?= e(App\Models\Curriculum::evalLabel($r['exam_type'])) ?></td><td class="num"><span class="ltr"><?= num($r['score'], 2) ?></span></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
