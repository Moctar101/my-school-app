<?php
$labels = ['active' => __('actif_3'), 'readonly' => __('expire_lecture_et_export_seulement'), 'pending' => __('en_cours_d_examen'), 'suspended' => __('suspendu_2'), 'expired' => __('expire_bloque')];
?>
<div class="page-head"><div><h1><?= e(__('abonnement_de_l_etablissement')) ?></h1><p><?= e($school['name']) ?></p></div></div>
<div class="kpis">
  <div class="kpi"><span class="kpi-label"><?= e(__('statut')) ?></span><span class="kpi-value"><span class="status-dot st-<?= e($state) ?>"></span><?= e($labels[$state] ?? $state) ?></span></div>
  <div class="kpi"><span class="kpi-label"><?= e(__('valide_jusqu_au')) ?></span><span class="kpi-value num"><?= $until === null ? __('exonere') : e($until) ?></span>
    <?php if ($daysLeft !== null): ?><span class="kpi-foot"><?= $daysLeft >= 0 ? __('reste_2') . (int) $daysLeft . __('jour_s_4') : __('expire_depuis') . abs((int) $daysLeft) . __('jour_s_4') ?></span><?php endif; ?></div>
  <?php if ($school['trial_ends'] && !$school['paid_until']): ?>
    <div class="kpi kpi-warn"><span class="kpi-label"><?= e(__('periode_d_essai')) ?></span><span class="kpi-value num"><?= e($school['trial_ends']) ?></span></div>
  <?php endif; ?>
</div>
<div class="grid-2 align-start">
  <section class="panel">
    <h2 class="h6 fw-bold"><?= e(__('mode_de_renouvellement')) ?></h2>
    <?php if ($price): ?><p><?= nl2br(e($price)) ?></p><?php endif; ?>
    <p class="mb-2"><?= e(__('contactez_l_administration_de_la_platefo_3')) ?></p>
    <?php if ($phone): ?><p class="mb-1"><a class="num" href="tel:<?= e($phone) ?>"><i class="bi bi-telephone"></i> <?= e($phone) ?></a></p><?php endif; ?>
    <?php if ($whatsapp): ?><p class="mb-0"><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $whatsapp)) ?>" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(__('ecrire_sur_whatsapp')) ?></a></p><?php endif; ?>
  </section>
  <section class="panel p-0">
    <h2 class="h6 fw-bold p-3 mb-0"><?= e(__('historique_des_abonnements')) ?></h2>
    <?php if (!$history): ?><p class="text-body-secondary px-3 pb-3 mb-0"><?= e(__('aucun_paiement_enregistre_pour_l_instant_2')) ?></p><?php else: ?>
    <table class="table mb-0 table-cards">
      <thead><tr><th><?= e(__('date_de_paiement')) ?></th><th><?= e(__('periode')) ?></th><th class="num"><?= e(__('montant')) ?></th></tr></thead>
      <tbody><?php foreach ($history as $h): ?>
        <tr><td data-label="<?= e(__('date_de_paiement')) ?>" class="num"><?= e($h['paid_at']) ?></td><td data-label="<?= e(__('periode')) ?>" class="num"><?= e($h['period_from']) ?> ← <?= e($h['period_to']) ?></td><td data-label="<?= e(__('montant')) ?>" class="num"><?= money($h['amount']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
  </section>
</div>
<?php if (!in_array($state, ['active', 'readonly'], true)): ?>
  <form method="post" action="<?= e(url('/logout')) ?>" class="mt-3"><?= csrf_field() ?><button class="btn btn-light"><?= e(__('se_deconnecter')) ?></button></form>
<?php endif; ?>
