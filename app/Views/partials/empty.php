<div class="empty-state">
  <i class="bi <?= e($icon ?? 'bi-inbox') ?>" aria-hidden="true"></i>
  <p class="fw-semibold mb-1"><?= e($title ?? 'لا توجد بيانات') ?></p>
  <?php if (!empty($text)): ?><p class="text-body-secondary small mb-3"><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($actionUrl)): ?><a class="btn btn-primary btn-sm" href="<?= e($actionUrl) ?>"><?= e($actionLabel ?? 'إضافة') ?></a><?php endif; ?>
</div>
