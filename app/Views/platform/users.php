<?php $me = App\Core\Auth::id(); ?>
<div class="page-head">
  <div><h1><?= e(__('tous_les_utilisateurs')) ?></h1><p><?= e(__('les_testeurs_peuvent_se_connecter_pendan')) ?></p></div>
  <div class="page-actions"><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ownerModal" data-fill="<?= json_attr(['_action' => url('/platform/users'), '_title' => __('nouvel_administrateur_de_plateforme'), '_new' => 1]) ?>"><i class="bi bi-person-plus"></i> <?= e(__('administrateur_de_plateforme')) ?></button></div>
</div>
<form class="filters" method="get" action="<?= e(url('/platform/users')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="<?= e(__('nom_d_utilisateur_nom_ou_etablissement')) ?>" aria-label="<?= e(__('rechercher')) ?>"></div>
  <label class="form-check d-flex align-items-center gap-2 m-0"><input class="form-check-input m-0" type="checkbox" name="testers" value="1" data-autosubmit<?= checked(($_GET['testers'] ?? '') === '1') ?>> <?= e(__('testeurs_seulement')) ?></label>
  <button class="btn btn-secondary"><?= e(__('rechercher')) ?></button>
</form>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('compte')) ?></th><th><?= e(__('etablissement')) ?></th><th><?= e(__('role')) ?></th><th><?= e(__('derniere_connexion')) ?></th><th class="text-end"></th></tr></thead>
    <tbody><?php foreach ($rows as $u): ?>
      <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
        <td data-label="<?= e(__('compte')) ?>"><strong><?= e($u['full_name']) ?></strong><small class="d-block num" dir="ltr"><?= e($u['username']) ?></small></td>
        <td data-label="<?= e(__('etablissement')) ?>"><?php if ($u['school_id']): ?><a href="<?= e(url('/platform/schools/' . $u['school_id'])) ?>"><?= e($u['school_name']) ?></a><?php else: ?>—<?php endif; ?></td>
        <td data-label="<?= e(__('role')) ?>"><?= e(role_label((int) $u['role_id'])) ?><?= (int) $u['is_tester'] ? ' <span class="chip">' . e(__('testeur')) . '</span>' : '' ?><?= (int) $u['is_active'] ? '' : ' <span class="chip chip-muted">' . e(__('desactive')) . '</span>' ?></td>
        <td data-label="<?= e(__('derniere_connexion')) ?>"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
        <td class="text-end actions">
          <?php if ((int) $u['role_id'] !== 9): ?>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/reset')) ?>" class="d-inline" data-confirm="<?= e(__('generer_un_nouveau_mot_de_passe')) ?> <?= e($u['username']) ?><?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="<?= e(__('nouveau_mot_de_passe')) ?>"><i class="bi bi-key"></i></button></form>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_tester"><button class="btn btn-sm btn-light" title="<?= e(__('testeur')) ?>"><i class="bi bi-bug"></i></button></form>
          <?php endif; ?>
          <?php if ((int) $u['id'] !== $me): ?>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_active"><button class="btn btn-sm btn-light" title="<?= (int) $u['is_active'] ? __('desactiver') : __('activer') ?>"><i class="bi <?= (int) $u['is_active'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>

<div class="modal fade" id="ownerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form autocomplete="off">
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('administrateur')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <p class="small text-body-secondary"><?= e(__('ce_compte_a_tous_les_droits')) ?></p>
      <div class="mb-2"><label class="form-label"><?= e(__('nom_complet')) ?></label><input class="form-control" name="full_name" required maxlength="150"></div>
      <div class="mb-2"><label class="form-label"><?= e(__('identifiant')) ?></label><input class="form-control" name="username" required dir="ltr"></div>
      <div class="input-group"><input class="form-control" type="password" name="password" id="opw" dir="ltr" autocomplete="new-password" placeholder="<?= e(__('mot_de_passe')) ?>">
        <button type="button" class="btn btn-outline-secondary" data-action="gen-password" data-target="opw"><i class="bi bi-magic"></i></button></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('creer')) ?></button></div>
  </form></div>
</div>
