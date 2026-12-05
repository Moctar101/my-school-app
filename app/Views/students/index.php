<?php
$canEdit = can([1, 2]);
$exportQ = array_filter(['class_id' => $f['class_id'] ?: null, 'status' => $f['status'], 'gender' => $f['gender'], 'q' => $f['q']]);
?>
<div class="page-head">
  <div>
    <h1><?= e(__('eleves')) ?></h1>
    <p><?= num($pg->total) ?> <?= e(__('eleve_s')) ?><?= $f['class_id'] && isset($classes) ? __('dans_la_classe_choisie') : '' ?></p>
  </div>
  <div class="page-actions">
    <?php if ($canEdit): ?>
      <a href="<?= e(url('/students/print', $exportQ)) ?>" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-printer"></i><span class="d-none d-sm-inline"> <?= e(__('imprimer_la_liste')) ?></span></a>
      <?php if (can([1])): ?>
        <a href="<?= e(url('/students/export', $exportQ)) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
      <?php endif; ?>
      <a href="<?= e(url('/students/import')) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-arrow-up"></i><span class="d-none d-sm-inline"> <?= e(__('importer_depuis_excel')) ?></span></a>
      <a href="<?= e(url('/students/create', ['class_id' => $f['class_id'] ?: null])) ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> <?= e(__('ajouter_un_eleve')) ?></a>
    <?php endif; ?>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/students')) ?>" role="search">
  <div class="filter-search">
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="<?= e(__('rechercher_par_nom_matricule_nni_ou')) ?>" aria-label="<?= e(__('rechercher')) ?>">
  </div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <option value=""><?= e(__('toutes_les_classes')) ?></option>
    <?php foreach ($classes as $c): ?>
      <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?> (<?= (int) $c['students_count'] ?>)</option>
    <?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="<?= e(__('statut')) ?>">
    <option value="active"<?= selected('active', $f['status']) ?>><?= e(__('inscrits_cette_annee')) ?></option>
    <option value="archived"<?= selected('archived', $f['status']) ?>><?= e(__('archives_2')) ?></option>
  </select>
  <select name="gender" class="form-select" data-autosubmit aria-label="<?= e(__('sexe')) ?>">
    <option value=""><?= e(__('les_deux_sexes')) ?></option>
    <option value="male"<?= selected('male', $f['gender']) ?>><?= e(__('garcons_2')) ?></option>
    <option value="female"<?= selected('female', $f['gender']) ?>><?= e(__('filles')) ?></option>
  </select>
  <button class="btn btn-secondary" type="submit"><?= e(__('rechercher')) ?></button>
</form>

<?php if (!$students): ?>
  <?php App\Core\View::partial('empty', [
      'icon' => 'bi-people', 'title' => $f['q'] !== '' ? __('aucun_resultat_pour_cette_recherche') : __('aucun_eleve_ici_pour_l_instant'),
      'text' => $f['q'] !== '' ? __('essayez_un_autre_mot_ou_effacez') : __('commencez_par_ajouter_le_premier_eleve'),
      'actionUrl' => $canEdit && $f['q'] === '' ? url('/students/create', ['class_id' => $f['class_id'] ?: null]) : null, 'actionLabel' => __('ajouter_un_eleve'),
  ]) ?>
<?php else: ?>
<div class="panel p-0">
  <table class="table table-hover align-middle mb-0 table-cards">
    <thead>
      <tr><th><?= e(__('eleve')) ?></th><th><?= e(__('matricule')) ?></th><th><?= e(__('classe')) ?></th><th><?= e(__('parent_tuteur')) ?></th><th class="text-end"><?= e(__('actions')) ?></th></tr>
    </thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td data-label="<?= e(__('eleve')) ?>">
          <a class="person" href="<?= e(url('/students/' . $s['id'])) ?>">
            <?php if ($s['photo']): ?>
              <img class="avatar" src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="" loading="lazy" width="36" height="36">
            <?php else: ?>
              <span class="avatar <?= $s['gender'] === 'female' ? 'f' : '' ?>"><?= e(initials($s['full_name'])) ?></span>
            <?php endif; ?>
            <span><strong><?= e($s['full_name']) ?></strong><small><?= e(gender_label($s['gender'])) ?><?= $s['archived_at'] ? __('archive_4') : '' ?></small></span>
          </a>
        </td>
        <td data-label="<?= e(__('matricule')) ?>" class="num"><?= e($s['school_number']) ?></td>
        <td data-label="<?= e(__('classe')) ?>"><?= e($s['class_name'] ?? '—') ?></td>
        <td data-label="<?= e(__('parent_tuteur')) ?>"><?php $g = primary_guardian($s); ?>
          <?= e($g['name'] ?: '—') ?>
          <?php if ($g['phone']): ?><a class="d-block small num" href="tel:<?= e($g['phone']) ?>"><?= e($g['phone']) ?></a><?php endif; ?>
        </td>
        <td class="text-end actions">
          <a class="btn btn-sm btn-light" href="<?= e(url('/students/' . $s['id'])) ?>" title="<?= e(__('fichier')) ?>"><i class="bi bi-person-vcard"></i><span class="d-md-none"> <?= e(__('fichier')) ?></span></a>
          <?php if ($canEdit): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('/students/' . $s['id'] . '/edit')) ?>" title="<?= e(__('modifier')) ?>"><i class="bi bi-pencil"></i><span class="d-md-none"> <?= e(__('modifier')) ?></span></a>
          <?php endif; ?>
          <?php if (can([1, 3])): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('/payments/create', ['student_id' => $s['id']])) ?>" title="<?= e(__('enregistrer_un_paiement')) ?>"><i class="bi bi-cash-coin"></i><span class="d-md-none"> <?= e(__('paiement')) ?></span></a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
<?php endif; ?>
