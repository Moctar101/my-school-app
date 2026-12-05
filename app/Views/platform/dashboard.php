<section class="today">
  <div>
    <p class="today-date"><?= e(weekday_ar(today())) ?><?= e(__('p635')) ?> <?= e(date_ar(today())) ?></p>
    <h1 class="today-title"><?= e(__('tableau_de_bord_plateforme')) ?></h1>
    <p class="today-sub"><?= num($total) ?> <?= e(__('etablissement_s')) ?> <?= num($students) ?> <?= e(__('eleve_s_3')) ?> <?= num($users) ?> <?= e(__('utilisateur_s_actif_s')) ?></p>
  </div>
  <div class="today-actions">
    <?php if ($byState['pending']): ?>
    <a href="<?= e(url('/platform/schools', ['state' => 'pending'])) ?>" class="btn <?= $byState['pending'] ? 'btn-warning' : 'btn-light' ?>"><i class="bi bi-hourglass-split"></i> <?= e(__('demandes_d_activation')) ?><?= (int) $byState['pending'] ?>)</a><?php endif; ?>
    <a href="<?= e(url('/platform/settings')) ?>" class="btn btn-light"><i class="bi bi-sliders"></i> <?= e(__('parametres')) ?></a>
  </div>
</section>

<?php if ($maintenance): ?>
  <div class="alert alert-warning"><i class="bi bi-tools"></i> <?= e(__('mode_maintenance_active_seuls_le_proprie')) ?> <a href="<?= e(url('/platform/settings')) ?>"><?= e(__('le_desactiver')) ?></a></div>
<?php endif; ?>

<div class="kpis">
  <a class="kpi kpi-good" href="<?= e(url('/platform/schools', ['state' => 'active'])) ?>"><span class="kpi-label"><?= e(__('etablissements_actifs')) ?></span><span class="kpi-value"><?= num($byState['active']) ?></span><span class="kpi-foot"><?= e(__('actifs_aujourd_hui')) ?> <?= num($activeToday) ?></span></a>
  <a class="kpi <?= $byState['expired'] + $byState['readonly'] ? 'kpi-alert' : '' ?>" href="<?= e(url('/platform/schools', ['state' => 'expired'])) ?>"><span class="kpi-label"><?= e(__('abonnements_expires')) ?></span><span class="kpi-value"><?= num($byState['expired'] + $byState['readonly']) ?></span><span class="kpi-foot"><?= e(__('dont_en_lecture_seule')) ?> <?= num($byState['readonly']) ?> · <?= e(__('suspendus')) ?> <?= num($byState['suspended']) ?></span></a>
  <a class="kpi" href="<?= e(url('/platform/subscriptions')) ?>"><span class="kpi-label"><?= e(__('revenus_du_mois')) ?></span><span class="kpi-value"><?= money($revenueMonth, false) ?></span><span class="kpi-foot"><?= e(__('depuis_le_debut_de_l_annee')) ?> <?= money($revenueYear, false) ?></span></a>
  <a class="kpi <?= $errors24h ? 'kpi-alert' : '' ?>" href="<?= e(url('/platform/logs')) ?>"><span class="kpi-label"><?= e(__('erreurs_des_dernieres_24_h')) ?></span><span class="kpi-value"><?= num($errors24h) ?></span><span class="kpi-foot"><?= e(__('connexions_echouees')) ?> <?= num($failed24h) ?></span></a>
</div>

<div class="grid-2">
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('nouvelles_inscriptions')) ?></h2><a class="small" href="<?= e(url('/platform/schools')) ?>"><?= e(__('tous')) ?></a></header>
    <?php if (!$pending): ?><p class="text-body-secondary mb-0"><?= e(__('aucune_inscription_en_14_jours')) ?></p><?php else: ?>
      <ul class="feed">
        <?php foreach (array_slice($pending, 0, 8) as $s): ?>
          <li>
            <span class="avatar sm"><?= e(initials($s['name'])) ?></span>
            <span class="feed-main"><a href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><strong><?= e($s['name']) ?></strong></a><small><?= e($s['city']) ?> · <?= e(App\Models\Curriculum::stages()[$s['stage']] ?? '') ?> · <?= e(date_ar($s['created_at'])) ?></small></span>
            <?php if ($s['status'] === 'active'): ?>
              <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/suspend')) ?>" data-confirm="<?= e(__('suspendre')) ?><?= e($s['name']) ?>»<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><?= e(__('suspendre_2')) ?></button></form>
            <?php elseif ($s['status'] !== 'suspended'): ?>
              <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/activate')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><?= e(__('activer')) ?></button></form>
            <?php else: ?><span class="chip chip-muted"><?= e(__('suspendu')) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('expirent_dans_les_14_jours')) ?></h2></header>
    <?php if (!$expiring): ?><p class="text-body-secondary mb-0"><?= e(__('aucun_abonnement_proche_de_l_expiration')) ?></p><?php else: ?>
      <ul class="feed">
        <?php foreach ($expiring as $s): ?>
          <li>
            <span class="avatar sm"><?= e(initials($s['name'])) ?></span>
            <span class="feed-main"><a href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><strong><?= e($s['name']) ?></strong></a><small><?= e($s['phone']) ?></small></span>
            <span class="chip <?= $s['days_left'] <= 3 ? 'chip-bad' : '' ?>"><?= (int) $s['days_left'] ?> <?= e(__('jour_s_2')) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('inscriptions_d_etablissements_12_mois')) ?></h2></header>
    <div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="<?= e(__('nombre_d_etablissements_inscrits_par_moi')) ?>"></div>
  </section>
</div>
