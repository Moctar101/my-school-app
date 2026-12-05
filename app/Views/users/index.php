<?php $me = user()['id']; ?>
<div class="page-head">
  <div>
    <h1><?= e(__('utilisateurs')) ?></h1>
    <p><?= e(__('directeur_tous_les_droits_surveillant_el')) ?></p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"
            data-fill="<?= json_attr(['_action' => url('/users'), '_title' => __('nouveau_compte'), 'role_id' => 2, 'employee_id' => '', 'is_active' => 1, '_new' => 1]) ?>"><i class="bi bi-person-plus"></i> <?= e(__('nouveau_compte')) ?></button>
  </div>
</div>

<?php $code = (string) (App\Core\Tenant::school()['code'] ?? ''); $link = full_url('/s/' . $code);
$waText = __('lien_de_connexion_a') . school_name() . ":\n" . $link . __('code_de_l_etablissement_2') . $code . __('le_nom_d_utilisateur_et_le'); ?>
<section class="panel login-link mb-3">
  <h2 class="h6 fw-bold mb-1"><i class="bi bi-link-45deg"></i> <?= e(__('lien_de_connexion_de_votre_etablissement')) ?></h2>
  <p class="small text-body-secondary mb-2"><?= e(__('envoyez_le_a_votre_personnel_il')) ?><b class="num ltr"><?= e($code) ?></b>» <?= e(__('deja_saisi_et_memorise_sur_leur')) ?></p>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <code class="ltr login-link-url" id="loginLink"><?= e($link) ?></code>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="copy" data-text="<?= e($link) ?>" data-done="<?= e(__('copie')) ?>"><i class="bi bi-clipboard"></i> <span><?= e(__('copier')) ?></span></button>
    <a class="btn btn-sm btn-success" href="<?= e('https://wa.me/?text=' . rawurlencode($waText)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(__('envoyer_par_whatsapp')) ?></a>
  </div>
</section>

<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('nom')) ?></th><th><?= e(__('identifiant')) ?></th><th><?= e(__('role')) ?></th><th><?= e(__('derniere_connexion')) ?></th><th><?= e(__('statut')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
        <td data-label="<?= e(__('nom')) ?>"><strong><?= e($u['full_name']) ?></strong><?= (int) $u['id'] === $me ? ' <span class="chip">' . e(__('lbl.you')) . '</span>' : '' ?></td>
        <td data-label="<?= e(__('identifiant')) ?>" dir="ltr" class="text-start num"><?= e($u['username']) ?></td>
        <td data-label="<?= e(__('role')) ?>"><?= e(role_label((int) $u['role_id'])) ?><?= $u['employee_name'] ? ' <small class="text-muted">(' . e($u['employee_name']) . ')</small>' : '' ?></td>
        <td data-label="<?= e(__('derniere_connexion')) ?>"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
        <td data-label="<?= e(__('statut')) ?>"><span class="chip <?= (int) $u['is_active'] ? 'chip-good' : 'chip-muted' ?>"><?= (int) $u['is_active'] ? __('actif_3') : __('desactive') ?></span></td>
        <td class="text-end actions">
          <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#userModal" title="<?= e(__('modifier')) ?>"
                  data-fill="<?= json_attr(['_action' => url('/users/' . $u['id']), '_title' => __('modifier_le_compte'), 'username' => $u['username'], 'full_name' => $u['full_name'], 'role_id' => (int) $u['role_id'], 'employee_id' => (int) $u['employee_id'] ?: '', 'is_active' => (int) $u['is_active']]) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> <?= e(__('modifier')) ?></span></button>
          <?php if ((int) $u['id'] !== $me): ?>
            <form method="post" action="<?= e(url('/users/' . $u['id'] . '/delete')) ?>" class="d-inline" data-confirm="<?= e(__('supprimer_le_compte')) ?><?= e($u['username']) ?>»<?= e(__('il_vaut_mieux_le_desactiver_que')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form autocomplete="off">
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('compte_s')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-12"><label class="form-label"><?= e(__('nom_complet')) ?></label><input class="form-control" name="full_name" required maxlength="150"></div>
        <div class="col-6"><label class="form-label"><?= e(__('identifiant')) ?></label><input class="form-control" name="username" required dir="ltr" pattern="[A-Za-z0-9_.\-]{3,50}" autocomplete="off"></div>
        <div class="col-6"><label class="form-label"><?= e(__('role')) ?></label><select class="form-select" name="role_id"><option value="1"><?= e(__('directeur')) ?></option><option value="2"><?= e(__('surveillant')) ?></option><option value="3"><?= e(__('comptable')) ?></option><option value="4"><?= e(__('enseignant')) ?></option></select></div>
        <div class="col-12"><label class="form-label"><?= e(__('fiche_de_l_enseignant')) ?> <small class="text-body-secondary"><?= e(__('role_enseignant_uniquement')) ?></small></label>
          <select class="form-select" name="employee_id"><option value="">—</option>
            <?php foreach ($teachers as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?><?= $t['username'] ? __('a_un_compte') : '' ?></option><?php endforeach; ?>
          </select>
          <div class="form-text"><?= e(__('ajoutez_d_abord_l_enseignant_dans')) ?></div></div>
        <div class="col-12">
          <label class="form-label"><?= e(__('mot_de_passe')) ?> <small class="text-body-secondary" data-only-edit><?= e(__('laisser_vide_pour_conserver_l_actuel')) ?></small></label>
          <div class="input-group">
            <input class="form-control" type="password" name="password" id="upw" dir="ltr" autocomplete="new-password" minlength="8">
            <button type="button" class="btn btn-outline-secondary" data-action="gen-password" data-target="upw" title="<?= e(__('generer_un_mot_de_passe_fort')) ?>"><i class="bi bi-magic"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-action="toggle-password" data-target="upw" aria-label="<?= e(__('afficher_2')) ?>"><i class="bi bi-eye"></i></button>
          </div>
          <div class="form-text">8 <?= e(__('caracteres_au_moins_melant_lettres_et_3')) ?></div>
        </div>
        <div class="col-12" data-only-edit><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="uact"><label class="form-check-label" for="uact"><?= e(__('compte_active')) ?></label></div></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>
