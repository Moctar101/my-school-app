<?php use App\Core\Audit; ?>
<div class="page-head">
  <div>
    <h1><?= e(__('journal_d_activite')) ?></h1>
    <p><?= e(__('toutes_les_connexions_ajouts_modificatio')) ?> <strong class="<?= $failed24h > 10 ? 'text-danger' : '' ?>"><?= num($failed24h) ?></strong></p>
  </div>
</div>
<form class="filters" method="get" action="<?= e(url('/audit')) ?>">
  <select name="action" class="form-select" data-autosubmit aria-label="<?= e(__('operation')) ?>">
    <option value=""><?= e(__('toutes_les_operations')) ?></option>
    <?php foreach (Audit::labels() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $action) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="user_id" class="form-select" data-autosubmit aria-label="<?= e(__('utilisateur')) ?>">
    <option value=""><?= e(__('tous_les_utilisateurs')) ?></option>
    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= selected($u['id'], $userId) ?>><?= e($u['full_name'] ?: $u['username']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-activity', 'title' => __('aucune_activite_enregistree')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-sm align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('heure')) ?></th><th><?= e(__('utilisateur')) ?></th><th><?= e(__('operation')) ?></th><th><?= e(__('element')) ?></th><th><?= e(__('details')) ?></th><th><?= e(__('adresse')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $bad = in_array($r['action'], ['login_failed', 'login_blocked', 'forbidden', 'delete'], true);
      $details = $r['details'] ? json_decode((string) $r['details'], true) : null; ?>
      <tr>
        <td data-label="<?= e(__('heure')) ?>" class="num text-nowrap"><?= e($r['created_at']) ?></td>
        <td data-label="<?= e(__('utilisateur')) ?>"><?= e($r['full_name'] ?? ($r['username'] ?? '—')) ?></td>
        <td data-label="<?= e(__('operation')) ?>"><span class="chip <?= $bad ? 'chip-bad' : '' ?>"><?= e(Audit::labels()[$r['action']] ?? $r['action']) ?></span></td>
        <td data-label="<?= e(__('element')) ?>"><?= e(Audit::entities()[$r['entity']] ?? $r['entity']) ?><?= $r['entity_id'] ? ' #' . (int) $r['entity_id'] : '' ?></td>
        <td data-label="<?= e(__('details')) ?>" class="small">
          <?php if (is_array($details)): foreach ($details as $k => $v): ?><span class="kvp"><?= e($k) ?>: <?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></span><?php endforeach; endif; ?>
        </td>
        <td data-label="<?= e(__('adresse')) ?>" class="num small" dir="ltr"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
