<div class="page-head">
  <div>
    <h1><?= e(__('sauvegarde')) ?></h1>
    <p><?= e(__('un_seul_fichier_contenant_toutes_les')) ?><?= $zip ? __('avec_les_photos_des_eleves_et') : '' ?>.</p>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="panel">
      <h2 class="h6"><i class="bi bi-cloud-download"></i> <?= e(__('telecharger_une_sauvegarde_maintenant')) ?></h2>
      <p class="small text-muted"><?= e(__('conservez_le_fichier_en_lieu_sur')) ?></p>
      <a class="btn btn-primary" href="<?= e(url('/backup/download')) ?>"><i class="bi bi-download"></i> <?= e(__('telecharger_la_sauvegarde')) ?><?= $zip ? 'ZIP' : 'JSON.GZ' ?>)</a>
      <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> <?= e(__('la_restauration_se_fait_uniquement_par')) ?></p>
    </section>
  </div>
  <div class="col-lg-5">
    <section class="panel">
      <h2 class="h6"><?= e(__('contenu_de_la_sauvegarde')) ?></h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <?php foreach ($labels as $t => $label): $n = $counts[$t] ?? 0; ?>
          <li><span><?= e($label) ?></span><b class="num"><?= num($n) ?></b></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
