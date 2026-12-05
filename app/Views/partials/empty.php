<div class="empty-state">
  <i class="bi <?= e($icon ?? 'bi-inbox') ?>" aria-hidden="true"></i>
  <p class="fw-semibold mb-1"><?= e($title ?? __('aucune_donnee_2')) ?></p>
  <?php if (!empty($text)): ?><p class="text-body-secondary small mb-3"><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($actionUrl)): ?><a class="btn btn-primary btn-sm" href="<?= e($actionUrl) ?>"><?= e($actionLabel ?? __('ajouter')) ?></a><?php endif; ?>
</div>
