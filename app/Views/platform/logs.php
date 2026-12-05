<div class="page-head">
  <div><h1>الأخطاء والسجل</h1><p>كل خطأ يظهر للمستخدم برقم مرجعي؛ ابحث عنه هنا لمعرفة السبب.</p></div>
  <div class="page-actions">
    <form method="post" action="<?= e(url('/platform/logs/clear')) ?>" data-confirm="مسح كل ملفات السجل؟"><?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i> مسح السجل</button></form>
  </div>
</div>
<div class="year-tabs">
  <a class="year-tab<?= $kind === 'errors' ? ' active' : '' ?>" href="<?= e(url('/platform/logs')) ?>">الأخطاء فقط</a>
  <a class="year-tab<?= $kind === 'all' ? ' active' : '' ?>" href="<?= e(url('/platform/logs', ['kind' => 'all'])) ?>">كل السجل</a>
</div>
<?php if ($files): ?><p class="small text-body-secondary"><?php foreach ($files as $f): ?><span class="chip num"><?= e($f['name']) ?> · <?= num($f['size'] / 1024, 1) ?> KB</span> <?php endforeach; ?></p><?php endif; ?>
<?php if (!$entries): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-check2-circle', 'title' => 'لا أخطاء مسجلة']) ?>
<?php else: ?>
<div class="panel">
  <?php foreach ($entries as $en): ?>
    <div class="log-entry">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="num small"><?= e($en['time']) ?></span>
        <?php if ($en['ref']): ?><span class="chip chip-bad num">#<?= e($en['ref']) ?></span><?php endif; ?>
      </div>
      <div class="small mt-1 ltr-block" dir="ltr"><?= e(mb_substr($en['message'], 0, 600)) ?></div>
      <?php if ($en['trace']): ?><details><summary class="small">التفاصيل</summary><pre><?= e(implode("\n", $en['trace'])) ?></pre></details><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
