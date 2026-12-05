<?php
$roles = ['teacher' => __('enseignant_2'), 'admin' => __('administratif'), 'accountant' => __('comptable'), 'staff' => __('agent'), 'other' => __('autres')];
$fields = ['full_name', 'phone', 'role', 'level', 'specialty', 'status', 'hire_date'];
if ($showSalary) { $fields[] = 'salary_type'; $fields[] = 'salary_amount'; }
?>
<div class="page-head">
  <div>
    <h1><?= e(__('personnel')) ?></h1>
    <p><?= count($rows) ?> <?= e(__('employe_s')) ?><?php if ($showSalary): ?> · <?= e(__('masse_salariale_mensuelle_des_actifs')) ?> <strong><?= money($monthlyTotal) ?></strong><?php endif; ?></p>
  </div>
  <div class="page-actions">
    <?php if ($showSalary): ?><a class="btn btn-outline-secondary" href="<?= e(url('/employees/export')) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
      <a class="btn btn-outline-secondary" href="<?= e(url('/employees/import')) ?>"><i class="bi bi-file-earmark-arrow-up"></i><span class="d-none d-sm-inline"> <?= e(__('importer')) ?></span></a><?php endif; ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal"
            data-fill="<?= json_attr(['_action' => url('/employees'), '_title' => __('nouvel_employe'), 'status' => 'active', 'role' => 'teacher', 'salary_type' => 'monthly', 'hire_date' => today()]) ?>"><i class="bi bi-person-plus"></i> <?= e(__('ajouter_un_employe')) ?></button>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/employees')) ?>">
  <select name="role" class="form-select" data-autosubmit aria-label="<?= e(__('fonction')) ?>">
    <option value=""><?= e(__('toutes_les_fonctions')) ?></option>
    <?php foreach ($roles as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $role) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="<?= e(__('statut')) ?>">
    <option value=""><?= e(__('tous_les_statuts')) ?></option>
    <option value="active"<?= selected('active', $status) ?>><?= e(__('actif')) ?></option>
    <option value="inactive"<?= selected('inactive', $status) ?>><?= e(__('archive_2')) ?></option>
  </select>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-person-badge', 'title' => __('aucun_employe')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('employe')) ?></th><th><?= e(__('fonction')) ?></th><th><?= e(__('telephone')) ?></th><?php if ($showSalary): ?><th class="num"><?= e(__('salaire')) ?></th><?php endif; ?><th><?= e(__('statut')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] !== 'active' ? 'row-muted' : '' ?>">
        <td data-label="<?= e(__('employe')) ?>"><strong><?= e($r['full_name']) ?></strong><?php if ($r['hire_date']): ?><small class="d-block text-body-secondary"><?= e(__('depuis')) ?> <?= e(date_ar($r['hire_date'])) ?></small><?php endif; ?></td>
        <td data-label="<?= e(__('fonction')) ?>"><?= e($roles[$r['role']] ?? $r['role']) ?><?= $r['specialty'] ? ' · ' . e($r['specialty']) : '' ?><?= $r['level'] ? ' · ' . e($r['level']) : '' ?></td>
        <td data-label="<?= e(__('telephone')) ?>"><?php if ($r['phone']): ?><a class="num" href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><?php else: ?>—<?php endif; ?></td>
        <?php if ($showSalary): ?><td data-label="<?= e(__('salaire')) ?>" class="num"><?= money($r['salary_amount'], false) ?><small class="d-block text-body-secondary"><?= $r['salary_type'] === 'hourly' ? __('de_l_heure') : __('par_mois') ?></small></td><?php endif; ?>
        <td data-label="<?= e(__('statut')) ?>"><span class="chip <?= $r['status'] === 'active' ? 'chip-good' : 'chip-muted' ?>"><?= $r['status'] === 'active' ? __('actif') : __('archive_2') ?></span></td>
        <td class="text-end actions">
          <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#employeeModal" title="<?= e(__('modifier')) ?>"
                  data-fill="<?= json_attr(['_action' => url('/employees/' . $r['id']), '_title' => __('modifier_l_employe')] + array_intersect_key($r, array_flip($fields))) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> <?= e(__('modifier')) ?></span></button>
          <?php if (can([1])): ?>
            <form method="post" action="<?= e(url('/employees/' . $r['id'] . '/delete')) ?>" class="d-inline" data-confirm="<?= e(__('supprimer_l_employe')) ?><?= e($r['full_name']) ?>»<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg"><form class="modal-content" method="post" data-modal-form data-employee-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('employe_s')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label"><?= e(__('nom_complet')) ?></label><input class="form-control" name="full_name" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label"><?= e(__('telephone')) ?></label><input class="form-control num" name="phone" type="tel" maxlength="13" dir="ltr"></div>
        <div class="col-md-4"><label class="form-label"><?= e(__('fonction')) ?></label><select class="form-select" name="role" required><?php foreach ($roles as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4" data-teacher-only><label class="form-label"><?= e(__('niveau')) ?></label><input class="form-control" name="level" maxlength="50" placeholder="<?= e(__('exemple_3e_annee')) ?>"></div>
        <div class="col-md-4" data-teacher-only><label class="form-label"><?= e(__('specialite')) ?></label><input class="form-control" name="specialty" maxlength="100" placeholder="<?= e(__('arabe_francais_bilingue')) ?>"></div>
        <?php if ($showSalary): ?>
        <div class="col-md-4"><label class="form-label"><?= e(__('type_de_salaire')) ?></label><select class="form-select" name="salary_type"><option value="monthly"><?= e(__('mensuel')) ?></option><option value="hourly"><?= e(__('a_l_heure')) ?></option></select></div>
        <div class="col-md-4"><label class="form-label"><?= e(__('montant_du_salaire')) ?></label><input class="form-control num" type="number" name="salary_amount" min="0" step="1" required></div>
        <?php endif; ?>
        <div class="col-md-4"><label class="form-label"><?= e(__('date_d_embauche')) ?></label><input class="form-control" type="date" name="hire_date"></div>
        <div class="col-md-4"><label class="form-label"><?= e(__('statut')) ?></label><select class="form-select" name="status"><option value="active"><?= e(__('actif')) ?></option><option value="inactive"><?= e(__('inactif')) ?></option></select></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>
