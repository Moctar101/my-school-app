<div class="page-head">
  <div>
    <h1>استرجاع نسخة احتياطية</h1>
    <p>المدرسة: <b><?= e($s['name']) ?></b> · الرمز <b class="num ltr"><?= e($s['code']) ?></b>. الاسترجاع يستبدل كل بيانات هذه المدرسة ببيانات النسخة، ولا يمس أي مدرسة أخرى.</p>
  </div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><i class="bi bi-arrow-right"></i> المدرسة</a></div>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= nl2br(e($error)) ?></div>
<?php else: ?>
  <section class="panel mb-3">
    <h2 class="h6">النسخة</h2>
    <p class="mb-0">مدرسة <b><?= e($meta['school']['name']) ?></b> (الرمز <span class="num ltr"><?= e($meta['school']['code']) ?></span>)
      · أُنشئت <span class="num"><?= e($meta['created_at']) ?></span> · <span class="num"><?= (int) $meta['files'] ?></span> ملف صور</p>
  </section>

  <?php if ($problems): ?>
    <div class="alert alert-danger"><b>لا يمكن الاسترجاع:</b><ul class="mb-0"><?php foreach ($problems as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <section class="panel p-0 mb-3">
    <table class="table align-middle mb-0">
      <thead><tr><th>البيانات</th><th class="num">الآن</th><th class="num">بعد الاسترجاع</th></tr></thead>
      <tbody>
      <?php foreach ($labels as $t => $label): $n = $current[$t] ?? 0; $after = $counts[$t] ?? 0; ?>
        <tr<?= $after !== $n ? ' class="row-changed"' : '' ?>><td><?= e($label) ?></td><td class="num"><?= num($n) ?></td><td class="num"><b><?= num($after) ?></b></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <?php if (!$problems): ?>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/restore')) ?>" class="panel border-danger">
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <p class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle"></i> كل ما أُضيف أو عُدّل في هذه المدرسة بعد تاريخ النسخة سيُحذف نهائياً.</p>
    <label class="form-label" for="cc">للتأكيد اكتب رمز المدرسة: <b class="num ltr"><?= e($s['code']) ?></b></label>
    <div class="d-flex gap-2 flex-wrap">
      <input class="form-control w-auto" id="cc" name="confirm_code" dir="ltr" autocomplete="off" required>
      <button class="btn btn-danger"><i class="bi bi-arrow-counterclockwise"></i> استرجاع النسخة</button>
    </div>
  </form>
  <?php endif; ?>
<?php endif; ?>
