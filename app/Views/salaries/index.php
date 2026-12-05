<?php
$q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'employee_id' => $f['employee_id'] ?: null]);
$empData = [];
foreach ($employees as $e) { $empData[(int) $e['id']] = ['type' => $e['salary_type'], 'amount' => (float) $e['salary_amount']]; }
?>
<div class="page-head">
  <div>
    <h1><?= e(__('salaires')) ?></h1>
    <p><?= num($pg->total) ?> <?= e(__('operation_s_total')) ?> <strong><?= money($total) ?></strong></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/salaries/export', $q)) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#salaryModal"
            data-fill="<?= json_attr(['_action' => url('/salaries'), '_title' => __('payer_un_salaire'), 'date' => today(), 'salary_type' => 'monthly']) ?>"><i class="bi bi-plus-lg"></i> <?= e(__('payer_un_salaire')) ?></button>
  </div>
</div>

<?php if ($unpaid): ?>
<section class="panel notice">
  <h2 class="h6 fw-bold mb-2"><i class="bi bi-info-circle"></i> <?= e(__('aucun_salaire_paye')) ?> <?= e(month_name((int) date('n'))) ?> <?= e(__('pour_2')) ?> <?= count($unpaid) ?> <?= e(__('employe_s')) ?></h2>
  <div class="chips">
    <?php foreach ($unpaid as $e): ?>
      <button class="chip chip-btn" data-bs-toggle="modal" data-bs-target="#salaryModal"
              data-fill="<?= json_attr(['_action' => url('/salaries'), '_title' => __('payer_le_salaire_de') . $e['full_name'], 'employee_id' => $e['id'], 'amount' => (float) $e['salary_amount'], 'date' => today(), 'salary_type' => 'monthly']) ?>">
        <?= e($e['full_name']) ?> · <?= money($e['salary_amount'], false) ?></button>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<form class="filters" method="get" action="<?= e(url('/salaries')) ?>">
  <select name="employee_id" class="form-select" data-autosubmit aria-label="<?= e(__('employe')) ?>">
    <option value=""><?= e(__('tout_le_personnel')) ?></option>
    <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"<?= selected($e['id'], $f['employee_id']) ?>><?= e($e['full_name']) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>

<?php if (!$rows): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-cash-stack', 'title' => __('aucun_salaire_sur_cette_periode')]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th><?= e(__('date')) ?></th><th><?= e(__('employe')) ?></th><th><?= e(__('type')) ?></th><th class="num"><?= e(__('montant')) ?></th><th><?= e(__('remarques')) ?></th><th class="text-end"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="<?= e(__('date')) ?>" class="num"><?= e($r['date']) ?></td>
        <td data-label="<?= e(__('employe')) ?>"><strong><?= e($r['employee_name']) ?></strong><small class="d-block text-body-secondary"><?= e(employee_role_label($r['employee_role'])) ?></small></td>
        <td data-label="<?= e(__('type')) ?>"><?= $r['salary_type'] === 'hourly' ? __('a_l_heure') : __('mensuel') ?></td>
        <td data-label="<?= e(__('montant')) ?>" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
        <td data-label="<?= e(__('remarques')) ?>"><?= e($r['note'] ?: '—') ?></td>
        <td class="text-end actions">
          <a class="btn btn-sm btn-light" href="<?= e(url('/salaries/' . $r['id'] . '/receipt')) ?>" target="_blank" rel="noopener" title="<?= e(__('recu')) ?>"><i class="bi bi-printer"></i></a>
          <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#salaryModal" title="<?= e(__('modifier')) ?>"
                  data-fill="<?= json_attr(['_action' => url('/salaries/' . $r['id']), '_title' => __('modifier_le_salaire'), 'employee_id' => $r['employee_id'], 'salary_type' => $r['salary_type'], 'amount' => (float) $r['amount'], 'date' => $r['date'], 'note' => $r['note']]) ?>"><i class="bi bi-pencil"></i></button>
          <form method="post" action="<?= e(url('/salaries/' . $r['id'] . '/delete')) ?>" class="d-inline" data-confirm="<?= e(__('supprimer_un_salaire')) ?> <?= e($r['employee_name']) ?> (<?= money($r['amount']) ?>)<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>

<div class="modal fade" id="salaryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form data-salary-form data-employees="<?= json_attr($empData) ?>">
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('salaire_2')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-12"><label class="form-label"><?= e(__('employe')) ?></label>
          <select class="form-select" name="employee_id" required>
            <option value="">— <?= e(__('choisir')) ?></option>
            <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= e($e['full_name']) ?> (<?= e(employee_role_label($e['role'])) ?>)<?= $e['status'] !== 'active' ? __('archive_3') : '' ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-6"><label class="form-label"><?= e(__('type')) ?></label><select class="form-select" name="salary_type"><option value="monthly"><?= e(__('mensuel')) ?></option><option value="hourly"><?= e(__('a_l_heure')) ?></option></select></div>
        <div class="col-6"><label class="form-label"><?= e(__('montant_mru')) ?></label><input class="form-control num" type="number" name="amount" min="1" step="1" required></div>
        <div class="col-6"><label class="form-label"><?= e(__('date')) ?></label><input class="form-control" type="date" name="date" required></div>
        <div class="col-6"><label class="form-label"><?= e(__('remarques')) ?></label><input class="form-control" name="note" maxlength="255"></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="print" value="1" id="sp"><label class="form-check-label" for="sp"><?= e(__('imprimer_le_recu_apres_l_enregistrement')) ?></label></div></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>
