<?php /** @var App\Core\Paginator $pg */ ?>
<?php if ($pg->total > 0): ?>
<div class="pager">
  <span class="text-body-secondary small">عرض <?= num($pg->from()) ?>–<?= num($pg->to()) ?> من <?= num($pg->total) ?></span>
  <?php if ($pg->pages > 1): ?>
  <nav aria-label="الصفحات">
    <ul class="pagination pagination-sm mb-0">
      <li class="page-item<?= $pg->page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= e($pg->link(max(1, $pg->page - 1))) ?>" aria-label="السابق"><i class="bi bi-chevron-right"></i></a></li>
      <?php
      $start = max(1, $pg->page - 2);
      $end = min($pg->pages, $pg->page + 2);
      for ($i = $start; $i <= $end; $i++): ?>
        <li class="page-item<?= $i === $pg->page ? ' active' : '' ?>"><a class="page-link" href="<?= e($pg->link($i)) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
      <li class="page-item<?= $pg->page >= $pg->pages ? ' disabled' : '' ?>"><a class="page-link" href="<?= e($pg->link(min($pg->pages, $pg->page + 1))) ?>" aria-label="التالي"><i class="bi bi-chevron-left"></i></a></li>
    </ul>
  </nav>
  <?php endif; ?>
</div>
<?php endif; ?>
