<?php
$u = user();
$isStaff = can([1, 2]);
$isFinance = can([1, 3]);
$hour = (int) date('G');
$greet = $hour < 12 ? __('bonjour_2') : __('bonsoir');
?>
<section class="today">
  <div>
    <p class="today-date"><?= e(weekday_ar($today)) ?><?= e(__('p635')) ?> <?= e(date_ar($today)) ?></p>
    <h1 class="today-title"><?= e($greet) ?><?= e(__('p635')) ?> <?= e(explode(' ', trim($u['full_name'] ?: $u['username']))[0]) ?></h1>
    <p class="today-sub"><?= e(__('annee_scolaire')) ?> <?= e($year['name'] ?? '—') ?></p>
  </div>
  <div class="today-actions">
    <?php if ($isStaff): ?>
      <a href="<?= e(url('/attendance/roll')) ?>" class="btn <?= !empty($rollDone) ? 'btn-light' : 'btn-warning' ?>">
        <i class="bi bi-calendar2-check"></i> <?= !empty($rollDone) ? __('modifier_les_absences_du_jour') : __('saisir_les_absences_du_jour') ?>
      </a>
      <a href="<?= e(url('/students/create')) ?>" class="btn btn-light"><i class="bi bi-person-plus"></i> <?= e(__('nouvel_eleve')) ?></a>
    <?php endif; ?>
    <?php if ($isFinance): ?>
      <a href="<?= e(url('/payments/create')) ?>" class="btn btn-light"><i class="bi bi-plus-circle"></i> <?= e(__('enregistrer_un_paiement')) ?></a>
    <?php endif; ?>
  </div>
</section>

<?php if (!$year): ?>
  <div class="alert alert-warning"><?= e(__('aucune_annee_scolaire_pour_l_instant')) ?> <a href="<?= e(url('/classes')) ?>"><?= e(__('ajoutez_l_annee_scolaire_et_les')) ?></a> <?= e(__('pour_commencer')) ?></div>
<?php endif; ?>

<div class="kpis">
  <?php if ($isStaff): ?>
    <a class="kpi" href="<?= e(url('/students')) ?>">
      <span class="kpi-label"><?= e(__('eleves_actifs')) ?></span>
      <span class="kpi-value"><?= num($students['total']) ?></span>
      <span class="kpi-foot"><?= num($students['male']) ?> <?= e(__('garcons')) ?> <?= num($students['female']) ?> <?= e(__('filles')) ?></span>
    </a>
    <a class="kpi <?= $absentToday > 0 ? 'kpi-alert' : '' ?>" href="<?= e(url('/attendance', ['from' => $today, 'to' => $today])) ?>">
      <span class="kpi-label"><?= e(__('absents_aujourd_hui')) ?></span>
      <span class="kpi-value"><?= num($absentToday) ?></span>
      <span class="kpi-foot"><?= $students['total'] ? num(100 - $absentToday / max(1, $students['total']) * 100, 0) . __('de_presence') : '—' ?></span>
    </a>
  <?php endif; ?>
  <?php if ($isFinance): ?>
    <a class="kpi kpi-good" href="<?= e(url('/payments/journal')) ?>">
      <span class="kpi-label"><?= e(__('recettes_du_mois')) ?></span>
      <span class="kpi-value"><?= money($incomeMonth, false) ?> <small><?= e(__('mru_2')) ?></small></span>
      <span class="kpi-foot"><?= e(__('depenses_et_salaires_2')) ?> <?= money($expensesMonth, false) ?></span>
    </a>
    <a class="kpi <?= $unpaidCount > 0 ? 'kpi-warn' : '' ?>" href="<?= e(url('/payments/unpaid')) ?>">
      <span class="kpi-label"><?= e(__('n_ont_pas_paye')) ?> <?= e(month_name((int) substr($currentPeriod, 5, 2))) ?></span>
      <span class="kpi-value"><?= num($unpaidCount) ?></span>
      <span class="kpi-foot"><?= e(__('voir_la_liste_et_les_numeros')) ?></span>
    </a>
  <?php endif; ?>
  <?php if ($isStaff && !$isFinance): ?>
    <a class="kpi" href="<?= e(url('/employees')) ?>">
      <span class="kpi-label"><?= e(__('employes_actifs')) ?></span>
      <span class="kpi-value"><?= num($employees) ?></span>
      <span class="kpi-foot"><?= e(__('gerer_le_personnel')) ?></span>
    </a>
  <?php endif; ?>
</div>

<div class="counts-strip" aria-label="<?= e(__('structure_de_l_etablissement')) ?>">
  <a href="<?= e(url(can([1]) ? '/teachers' : (can([2]) ? '/employees' : '/'))) ?>"><i class="bi bi-easel" aria-hidden="true"></i><b class="num"><?= num($counts['teachers']) ?></b><span><?= e(__('dash.teachers')) ?><?= $counts['accounts'] ? ' · <span class="num">' . num($counts['accounts']) . '</span> ' . e(__('lbl.with_account')) : '' ?></span></a>
  <a href="<?= e(url($isStaff ? '/classes' : '/')) ?>"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><b class="num"><?= num($counts['classes']) ?></b><span><?= e(__('classe_s')) ?></span></a>
  <a href="<?= e(url($isStaff ? '/subjects' : '/')) ?>"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><b class="num"><?= num($counts['subjects']) ?></b><span><?= e(__('matiere_s')) ?></span></a>
</div>

<div class="grid-2">
  <?php if ($isFinance && !empty($chart)): ?>
  <section class="panel">
    <header class="panel-head">
      <h2><?= e(__('recettes_et_depenses_de_l_annee')) ?></h2>
      <a href="<?= e(url('/reports/finance')) ?>" class="small"><?= e(__('rapport_financier')) ?></a>
    </header>
    <div class="chart" data-chart="<?= json_attr($chart) ?>" role="img" aria-label="<?= e(__('comparaison_mensuelle_des_recettes_et_de')) ?>"></div>
  </section>
  <?php endif; ?>

  <?php if ($isStaff): ?>
  <section class="panel">
    <header class="panel-head">
      <h2><?= e(__('les_classes_aujourd_hui')) ?></h2>
      <a href="<?= e(url('/classes')) ?>" class="small"><?= e(__('gerer_les_classes')) ?></a>
    </header>
    <?php if (!$classes): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-grid-3x3-gap', 'title' => __('aucune_classe_cette_annee_2'), 'actionUrl' => url('/classes'), 'actionLabel' => __('ajouter_une_classe')]) ?>
    <?php else: ?>
    <ul class="class-list">
      <?php foreach ($classes as $c):
        $n = (int) $c['students_count'];
        $pct = $n ? round(($n - $c['absent']) / $n * 100) : 0; ?>
        <li>
          <a href="<?= e(url('/students', ['class_id' => $c['id']])) ?>">
            <span class="class-name"><?= e($c['name']) ?></span>
            <span class="class-meta"><?= num($n) ?> <?= e(__('eleve_s')) ?><?php if ($c['absent']): ?> · <b class="text-danger"><?= num($c['absent']) ?> <?= e(__('absent')) ?></b><?php endif; ?></span>
            <span class="meter" data-value="<?= (int) $pct ?>" aria-label="<?= e(__('taux_de_presence')) ?> <?= (int) $pct ?>%"><span></span></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($isFinance): ?>
  <section class="panel">
    <header class="panel-head">
      <h2><?= e(__('derniers_paiements')) ?></h2>
      <a href="<?= e(url('/payments/journal')) ?>" class="small"><?= e(__('historique_complet')) ?></a>
    </header>
    <?php if (empty($recentPayments)): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-receipt', 'title' => __('aucun_paiement_enregistre_pour_l_instant'), 'actionUrl' => url('/payments/create'), 'actionLabel' => __('enregistrer_un_paiement')]) ?>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($recentPayments as $p): ?>
          <li>
            <span class="avatar sm"><?= e(initials($p['full_name'])) ?></span>
            <span class="feed-main"><strong><?= e($p['full_name']) ?></strong><small><?= e($p['class_name']) ?> · <?= e($p['fee_type'] === 'monthly' ? month_name((int) substr((string) $p['period'], 5, 2)) : App\Models\Fee::typeLabel($p['fee_type'])) ?></small></span>
            <span class="feed-amount"><?= money($p['amount'], false) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
