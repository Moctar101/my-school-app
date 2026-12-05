<?php
/**
 * @var string $kind students|employees
 * @var ?array $job
 */
$isStudents = $kind === 'students';
$noun = $isStudents ? 'تلميذ' : 'موظف';
$st = $job['state'] ?? null;
$statusLabel = ['error' => 'خطأ', 'dup' => 'مكرر', 'unmapped' => 'قسم غير معروف', 'skipped_class' => 'قسم متجاهَل'];
$statusChip = ['error' => 'chip-bad', 'dup' => 'chip-warn', 'unmapped' => 'chip-warn', 'skipped_class' => 'chip-muted'];
?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url($back)) ?>"><i class="bi bi-arrow-right"></i> <?= $isStudents ? 'التلاميذ' : 'الموظفون' ?></a>
    <h1><?= e($pageTitle) ?></h1>
    <p>من ملف Excel أو CSV: تنزيل القالب ← تعبئته ← رفعه ← مراجعة الأخطاء ← الاستيراد.</p>
  </div>
</div>

<?php if (!$job): ?>
<div class="grid-2 align-start">
  <section class="panel">
    <header class="panel-head"><h2>1. نزّل القالب واملأه</h2></header>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <?php if ($xlsx): ?>
        <a class="btn btn-primary" href="<?= e(url($base . '/template', ['format' => 'xlsx'])) ?>"><i class="bi bi-file-earmark-excel"></i> قالب Excel</a>
      <?php endif; ?>
      <a class="btn btn-outline-secondary" href="<?= e(url($base . '/template', ['format' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> قالب CSV</a>
    </div>
    <p class="small text-body-secondary mb-2">الأعمدة (المعلَّمة بـ * إجبارية). ترتيبها حر، والسطر الأول للعناوين. سطر «مثال» في القالب يُتجاهل.</p>
    <ul class="list-plain small mb-0">
      <?php foreach ($columns as [$label, , $required, $example]): ?>
        <li><b><?= e($label) ?></b><?= $required ? ' <span class="req">*</span>' : '' ?><?= $example !== '' && !str_starts_with($example, 'مثال') ? ' — مثال: <span class="num">' . e($example) . '</span>' : '' ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($isStudents): ?>
      <p class="small mt-2 mb-0">الجنس: ذكر/أنثى · التاريخ: 2015-03-21 أو 21/03/2015 · الرقم المدرسي فارغ = ترقيم تلقائي · القسم كما هو في «الأقسام» (يمكن ربطه بعد الرفع).</p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <header class="panel-head"><h2>2. ارفع الملف</h2></header>
    <form method="post" action="<?= e(url($base)) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="file" class="form-control mb-2" name="file" required accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" aria-label="الملف">
      <p class="form-text">xlsx<?= $xlsx ? '' : ' (غير مدعوم على هذا الخادم)' ?> أو CSV حتى 3 م.ب و3000 سطر. ملفات CSV المحفوظة من Excel العربي (Windows-1256) تُحوَّل تلقائياً.</p>
      <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> رفع ومعاينة</button>
    </form>
    <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-shield-check"></i> لا يُحفظ شيء قبل أن تراجع المعاينة وتضغط «استيراد».</p>
  </section>
</div>

<?php else: ?>

<section class="panel">
  <header class="panel-head">
    <h2>الملف: <span class="ltr"><?= e($job['file']) ?></span></h2>
    <?php if (!$st['started']): ?><a class="btn btn-sm btn-light" href="<?= e(url($base)) ?>"><i class="bi bi-arrow-repeat"></i> رفع ملف آخر</a><?php endif; ?>
  </header>
  <p class="small text-body-secondary">
    <?= $job['format'] === 'xlsx' ? 'ملف Excel' : 'ملف CSV بترميز <span class="ltr">' . e($job['encoding']) . '</span>' . ($job['encoding'] !== 'UTF-8' ? ' (حُوِّل إلى UTF-8)' : '') ?>
    · <?= num($summary['total']) ?> سطر</p>
  <div class="kpis">
    <div class="kpi"><span class="kpi-label">جاهز للاستيراد</span><span class="kpi-value text-success"><?= num($summary['ready']) ?></span></div>
    <div class="kpi"><span class="kpi-label">أخطاء</span><span class="kpi-value<?= $summary['error'] ? ' text-danger' : '' ?>"><?= num($summary['error']) ?></span></div>
    <div class="kpi"><span class="kpi-label">مكررون (يُتخطون)</span><span class="kpi-value"><?= num($summary['dup']) ?></span></div>
    <?php if ($isStudents): ?><div class="kpi"><span class="kpi-label">بقسم غير معروف</span><span class="kpi-value<?= $summary['unmapped'] ? ' text-warning' : '' ?>"><?= num($summary['unmapped']) ?></span></div><?php endif; ?>
  </div>
</section>

<?php if ($st['finished']): ?>
  <section class="panel">
    <header class="panel-head"><h2><i class="bi bi-check-circle text-success"></i> انتهى الاستيراد</h2></header>
    <p>أُضيف <b><?= num($st['inserted']) ?></b> <?= $noun ?>، وتُخطي <b><?= num($st['skipped']) ?></b> سطراً (أخطاء أو مكررون).</p>
    <?php if ($st['failed']): ?>
      <p class="mb-1">أسطر تعذّر إدراجها:</p>
      <ul class="small"><?php foreach ($st['failed'] as $f): ?><li>السطر <?= (int) $f['line'] ?> — <?= e($f['name']) ?>: <?= e($f['why']) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url($back)) ?>"><?= $isStudents ? 'عرض التلاميذ' : 'عرض الموظفين' ?></a>
    <a class="btn btn-light" href="<?= e(url($base)) ?>">استيراد ملف آخر</a>
  </section>
<?php else: ?>

  <?php if ($isStudents && $job['classes'] && !$st['started']): ?>
  <section class="panel">
    <header class="panel-head"><h2>الأقسام في الملف</h2></header>
    <?php if (!$classes): ?>
      <div class="alert alert-warning">لا أقسام في السنة الحالية. <a href="<?= e(url('/classes')) ?>">أنشئ الأقسام</a> ثم ارفع الملف من جديد.</div>
    <?php else: ?>
    <form method="post" action="<?= e(url($base . '/map')) ?>">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($job['token']) ?>">
      <div class="map-grid">
        <?php $i = 0; foreach ($job['classes'] as $name => $cid): ?>
          <label class="form-label" for="map<?= $i ?>"><?= e($name) ?> <?= $cid === null ? '<span class="chip chip-warn">غير معروف</span>' : '' ?></label>
          <select class="form-select" id="map<?= $i ?>" name="map[<?= $i ?>]">
            <?php if ($cid === null): ?><option value="">— اختر القسم —</option><?php endif; ?>
            <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $cid) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            <option value="skip"<?= $cid === 0 ? ' selected' : '' ?>>تجاهل أسطر هذا القسم</option>
          </select>
        <?php $i++; endforeach; ?>
      </div>
      <button class="btn btn-outline-primary mt-3" type="submit"><i class="bi bi-link-45deg"></i> حفظ الربط</button>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php
  $problems = array_values(array_filter($job['records'], static fn($r) => App\Models\Importer::status($job, $r) !== 'ready'));
  $sample = array_slice(array_values(array_filter($job['records'], static fn($r) => App\Models\Importer::status($job, $r) === 'ready')), 0, 8);
  ?>
  <?php if ($problems): ?>
  <section class="panel p-0">
    <header class="panel-head px-3 pt-3"><h2>أسطر لن تُستورد (<?= count($problems) ?>)</h2></header>
    <table class="table table-sm align-middle mb-0 table-cards">
      <thead><tr><th>السطر</th><th>الاسم</th><th>الحالة</th><th>السبب</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($problems, 0, 300) as $r): $s = App\Models\Importer::status($job, $r); ?>
        <tr>
          <td data-label="السطر" class="num"><?= (int) $r['line'] ?></td>
          <td data-label="الاسم"><?= e($r['raw']['full_name'] ?? '') ?></td>
          <td data-label="الحالة"><span class="chip <?= e($statusChip[$s]) ?>"><?= e($statusLabel[$s]) ?></span></td>
          <td data-label="السبب" class="small"><?= e($s === 'error' ? implode(' · ', $r['err']) : ($s === 'dup' ? $r['dup'] : 'القسم: ' . ($r['d']['class'] ?? ''))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (count($problems) > 300): ?><p class="small p-3 mb-0">… و<?= count($problems) - 300 ?> سطراً آخر.</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($sample && !$st['started']): ?>
  <section class="panel p-0">
    <header class="panel-head px-3 pt-3"><h2>عيّنة من الأسطر الجاهزة</h2></header>
    <table class="table table-sm mb-0 table-cards">
      <thead><tr><th>السطر</th><th>الاسم</th><?php if ($isStudents): ?><th>الجنس</th><th>الميلاد</th><th>القسم</th><th>ولي الأمر</th><?php else: ?><th>الوظيفة</th><th>الهاتف</th><th>الراتب</th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($sample as $r): $d = $r['d']; ?>
        <tr>
          <td data-label="السطر" class="num"><?= (int) $r['line'] ?></td>
          <td data-label="الاسم"><?= e($d['full_name']) ?></td>
          <?php if ($isStudents): ?>
            <td data-label="الجنس"><?= e(gender_label($d['gender'])) ?></td>
            <td data-label="الميلاد" class="num"><?= e($d['birth_date'] ?? '—') ?></td>
            <td data-label="القسم"><?php foreach ($classes as $c) { if ((int) $c['id'] === (int) ($job['classes'][$d['class']] ?? -1)) { echo e($c['name']); } } ?></td>
            <td data-label="ولي الأمر"><?= e($d['guardian_name'] ?: '—') ?> <span class="num"><?= e($d['guardian_phone'] ?? '') ?></span></td>
          <?php else: ?>
            <td data-label="الوظيفة"><?= e(employee_role_label($d['role'])) ?></td>
            <td data-label="الهاتف" class="num"><?= e($d['phone'] ?? '—') ?></td>
            <td data-label="الراتب" class="num"><?= money($d['salary_amount']) ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endif; ?>

  <section class="panel sticky-bar">
    <form method="post" action="<?= e(url($base . '/run')) ?>" data-import-run>
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($job['token']) ?>">
      <progress class="w-100 mb-2" max="<?= (int) $summary['total'] ?>" value="<?= (int) $st['done'] ?>"<?= $st['started'] ? '' : ' hidden' ?>></progress>
      <p class="small mb-2" data-import-status><?= $st['started'] ? 'تمت معالجة ' . num($st['done']) . ' من ' . num($summary['total']) . ' — أُضيف ' . num($st['inserted']) . '.' : '' ?></p>
      <?php if ($summary['unmapped'] > 0 && !$st['started']): ?>
        <p class="text-warning small mb-2">اربط الأقسام غير المعروفة أعلاه (أو اختر «تجاهل») قبل الاستيراد.</p>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit"<?= ($summary['ready'] === 0 || ($summary['unmapped'] > 0 && !$st['started'])) ? ' disabled' : '' ?>>
        <i class="bi bi-database-add"></i> <?= $st['started'] ? 'متابعة الاستيراد' : 'استيراد ' . num($summary['ready']) . ' ' . $noun ?>
      </button>
      <span class="small text-body-secondary ms-2">على دفعات من <?= App\Models\Importer::BATCH ?> سطر.</span>
    </form>
  </section>
<?php endif; ?>
<?php endif; ?>
