<?php $labels = ['active' => __('actif_2'), 'pending' => __('en_cours_d_examen'), 'suspended' => __('suspendu'), 'readonly' => __('expire_lecture_seule'), 'expired' => __('expire')]; ?>
<div class="page-head">
  <div><h1><?= e(__('etablissements')) ?></h1><p><?= count($rows) ?> <?= e(__('etablissement_3')) ?></p></div>
  <div class="page-actions">
    <form method="post" action="<?= e(url('/platform/demo')) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary" title="<?= e(__('etablissement_fictif_pour_les_essais_et')) ?>"><i class="bi bi-easel"></i> <?= e(__('etablissement_de_demonstration_2')) ?></button></form>
    <a class="btn btn-outline-secondary" href="<?= e(url('/platform/schools', ['q' => $q, 'state' => $state, 'export' => 1])) ?>"><i class="bi bi-filetype-csv"></i> <?= e(__('exporter')) ?></a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/schools')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="<?= e(__('nom_de_l_etablissement_ville_ou')) ?>" aria-label="<?= e(__('rechercher')) ?>"></div>
  <select name="state" class="form-select" data-autosubmit aria-label="<?= e(__('statut')) ?>">
    <option value=""><?= e(__('tous_les_statuts')) ?></option>
    <?php foreach ($labels as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $state) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-secondary"><?= e(__('rechercher')) ?></button>
</form>
<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-buildings', 'title' => __('aucun_etablissement')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('etablissement')) ?></th><th><?= e(__('statut')) ?></th><th><?= e(__('valide_jusqu_au_2')) ?></th><th class="num"><?= e(__('eleves')) ?></th><th><?= e(__('derniere_connexion')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="<?= e(__('etablissement')) ?>"><a href="<?= e(url('/platform/schools/' . $r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a>
          <small class="d-block text-body-secondary"><?= e($r['city']) ?> · <?= e(App\Models\Curriculum::stages()[$r['stage']] ?? '') ?> · <span class="num"><?= e($r['phone']) ?></span></small></td>
        <td data-label="<?= e(__('statut')) ?>"><span class="status-dot st-<?= e($r['state']) ?>"></span><?= e($labels[$r['state']] ?? $r['state']) ?><?= (int) $r['is_exempt'] ? ' <span class="chip">' . e(__('lbl.exempt_f')) . '</span>' : '' ?></td>
        <td data-label="<?= e(__('valide_jusqu_au_2')) ?>" class="num"><?= $r['days_left'] === null ? '—' : e(App\Core\Tenant::validUntil($r)) . ' (' . (int) $r['days_left'] . __('j_2') ?></td>
        <td data-label="<?= e(__('eleves')) ?>" class="num"><?= num($r['students']) ?></td>
        <td data-label="<?= e(__('derniere_connexion')) ?>"><?= $r['last_login'] ? e(date_ar($r['last_login'], true)) : '—' ?></td>
        <td class="text-end actions">
          <?php if ($r['status'] !== 'active'): ?>
            <form method="post" action="<?= e(url('/platform/schools/' . $r['id'] . '/activate')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><?= e(__('activer')) ?></button></form>
          <?php endif; ?>
          <a class="btn btn-sm btn-light" href="<?= e(url('/platform/schools/' . $r['id'])) ?>"><?= e(__('gerer')) ?></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
