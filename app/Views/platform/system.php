<div class="page-head">
  <div>
    <h1>تشخيص الخادم</h1>
    <p>ما يتوفر على الاستضافة، وما يعمل بديلاً حين يغيب امتداد. افتح هذه الصفحة بعد كل نقل أو تغيير في الاستضافة.</p>
  </div>
</div>

<section class="panel p-0 mb-3">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الامتداد</th><th>الحالة</th><th>ما يتأثر</th><th>البديل حين يغيب</th></tr></thead>
    <tbody>
    <?php foreach ($ext as $x): ?>
      <tr>
        <td data-label="الامتداد"><b class="ltr num"><?= e($x['name']) ?></b><?= $x['required'] ? ' <span class="chip">ضروري</span>' : '' ?></td>
        <td data-label="الحالة"><?php if ($x['ok']): ?><span class="chip chip-good"><i class="bi bi-check-lg"></i> متوفر</span>
          <?php else: ?><span class="chip <?= $x['required'] ? 'chip-bad' : 'chip-muted' ?>"><i class="bi bi-x-lg"></i> غير متوفر</span><?php endif; ?></td>
        <td data-label="ما يتأثر"><?= e($x['feature']) ?></td>
        <td data-label="البديل"><?= $x['ok'] ? '<span class="text-muted">—</span>' : e($x['fallback'] ?? 'لا بديل: التطبيق لا يعمل بدونه') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<div class="row g-3">
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6">PHP والقاعدة</h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <li><span>PHP</span><b class="ltr num"><?= e($php) ?> (<?= e($sapi) ?>)</b></li>
        <li><span>قاعدة البيانات</span><b class="ltr num"><?= e($db) ?></b></li>
        <li><span>إصدار البنية (الكود / القاعدة)</span><b class="num"><?= (int) $schema['code'] ?> / <?= $schema['db'] === null ? '—' : (int) $schema['db'] ?></b></li>
        <li><span>المنطقة الزمنية</span><b class="ltr num"><?= e($tz) ?></b></li>
        <?php foreach ($ini as $k => $v): ?><li><span class="ltr"><?= e($k) ?></span><b class="ltr num"><?= e((string) $v) ?></b></li><?php endforeach; ?>
      </ul>
    </section>
  </div>
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6">المجلدات</h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <?php foreach ($dirs as $d => $st): ?>
          <li><span class="ltr"><?= e($d) ?></span><?= $st === 'ok' ? '<span class="chip chip-good">قابل للكتابة</span>' : ($st === 'readonly' ? '<span class="chip chip-bad">للقراءة فقط</span>' : '<span class="chip chip-muted">غير موجود (يُنشأ عند الحاجة)</span>') ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
