<?php
$phone = App\Core\Settings::platform('platform_phone', '');
$wa = App\Core\Settings::platform('platform_whatsapp', '');
$texts = [
    'pending'     => ['bi-hourglass-split', __('demande_d_inscription_en_cours_d'), __('nous_avons_enregistre_votre_etablissemen')],
    'suspended'   => ['bi-pause-circle', __('compte_de_l_etablissement_suspendu'), __('le_compte_de_l_etablissement_est')],
    'expired'     => ['bi-calendar-x', __('abonnement_de_l_etablissement_expire'), __('le_delai_de_lecture_et_d') . App\Core\Tenant::GRACE_DAYS . __('jours_vos_donnees_sont_integralement_con')],
    'maintenance' => ['bi-tools', __('maintenance'), $message ?? ''],
    'missing'     => ['bi-question-circle', __('aucun_etablissement_lie_a_ce_compte'), __('contactez_l_administration_de_la_platefo_2')],
];
[$icon, $title, $text] = $texts[$state] ?? $texts['missing'];
?>
<div class="state-card">
  <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
  <h2 class="h5 fw-bold"><?= e($title) ?></h2>
  <?php if (!empty($school['name'])): ?><p class="fw-semibold mb-1"><?= e($school['name']) ?></p><?php endif; ?>
  <p class="text-body-secondary"><?= e($text) ?></p>
  <?php if ($state === 'expired' && ($price = App\Core\Settings::platform('price_text'))): ?>
    <p class="small"><?= nl2br(e($price)) ?></p>
  <?php endif; ?>
  <?php if ($phone || $wa): ?>
    <p class="small mb-3">
      <?php if ($phone): ?><a href="tel:<?= e($phone) ?>" class="num"><i class="bi bi-telephone"></i> <?= e($phone) ?></a><?php endif; ?>
      <?php if ($wa): ?> · <a href="https://wa.me/<?= e(preg_replace('/\D/', '', $wa)) ?>" rel="noopener" class="num"><i class="bi bi-whatsapp"></i> <?= e(__('whatsapp')) ?></a><?php endif; ?>
    </p>
  <?php endif; ?>
  <?php if (App\Core\Auth::check()): ?>
    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-light"><?= e(__('se_deconnecter')) ?></button></form>
  <?php endif; ?>
</div>
