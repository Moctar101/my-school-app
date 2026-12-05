<?php
$labels = ['active' => __('actif_2'), 'pending' => __('en_cours_d_examen'), 'suspended' => __('suspendu'), 'readonly' => __('abonnement_expire_lecture_et_export_seul'), 'expired' => __('abonnement_expire_bloque')];
$suggest = date('Y-m-d', strtotime('+3 months', strtotime(max(today(), (string) ($until ?? today())))));
?>
<a class="back-link" href="<?= e(url('/platform/schools')) ?>"><i class="bi bi-arrow-right"></i> <?= e(__('etablissements')) ?></a>
<section class="profile">
  <span class="avatar xl"><?= e(initials($s['name'])) ?></span>
  <div class="profile-main">
    <h1><?= e($s['name']) ?></h1>
    <p>
      <span class="chip"><span class="status-dot st-<?= e($state) ?>"></span><?= e($labels[$state] ?? $state) ?></span>
      <span class="chip"><?= e(App\Models\Curriculum::stages()[$s['stage']] ?? '') ?></span>
      <?php if ((int) $s['is_exempt']): ?><span class="chip chip-good"><?= e(__('exonere_d_abonnement')) ?></span><?php endif; ?>
      <span class="chip num">#<?= (int) $s['id'] ?></span>
      <span class="chip num ltr" title="<?= e(__('code_de_connexion')) ?>"><i class="bi bi-key"></i> <?= e($s['code']) ?></span>
    </p>
  </div>
  <div class="profile-actions">
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/enter')) ?>"><?= csrf_field() ?><button class="btn btn-light"><i class="bi bi-box-arrow-in-left"></i> <?= e(__('acceder_en_mode_support')) ?></button></form>
    <?php if ($s['status'] !== 'active'): ?>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/activate')) ?>"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?= e(__('activer_2')) ?><?= (int) $trialDays ?> <?= e(__('jours_d_essai')) ?></button></form>
    <?php else: ?>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/suspend')) ?>" data-confirm="<?= e(__('suspendre')) ?><?= e($s['name']) ?>»<?= e(__('ses_utilisateurs_ne_pourront_plus_se')) ?>"><?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-pause-circle"></i> <?= e(__('suspendre_2')) ?></button></form>
    <?php endif; ?>
  </div>
</section>

<?php if ($demoPassword !== null): ?>
  <div class="alert alert-info mt-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div><b><?= e(__('etablissement_de_demonstration')) ?></b> — <?= e(__('donnees_fictives_connexion_code')) ?> <b class="num ltr"><?= e($s['code']) ?></b><?= e(__('p635')) ?>

      <?= e(__('comptes')) ?> <span class="num ltr">admin</span> / <span class="num ltr">surv</span> / <span class="num ltr">compta</span> / <span class="num ltr">prof1</span>…<?= e(__('p635')) ?>

      <?= e(__('mot_de_passe')) ?> <b class="num ltr"><?= e($demoPassword) ?></b></div>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/demo-reset')) ?>" data-confirm="<?= e(__('reinitialiser_l_etablissement_de_demonst')) ?>">
      <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> <?= e(__('reinitialiser')) ?></button>
    </form>
  </div>
<?php endif; ?>

<div class="kpis mt-3">
  <?php foreach ($stats as $k => $v): ?><div class="kpi"><span class="kpi-label"><?= e($k) ?></span><span class="kpi-value"><?= num($v) ?></span></div><?php endforeach; ?>
</div>

<div class="grid-2 align-start">
  <section class="panel">
    <header class="panel-head"><h2><?= e(__('abonnement')) ?></h2>
      <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/exempt')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= (int) $s['is_exempt'] ? __('annuler_l_exoneration') : __('exonerer_de_l_abonnement') ?></button></form>
    </header>
    <dl class="facts mb-3">
      <div><dt><?= e(__('periode_d_essai_jusqu_au_2')) ?></dt><dd class="num"><?= e($s['trial_ends'] ?: '—') ?></dd></div>
      <div><dt><?= e(__('paye_jusqu_au')) ?></dt><dd class="num"><?= e($s['paid_until'] ?: '—') ?></dd></div>
      <div><dt><?= e(__('valide_jusqu_au_2')) ?></dt><dd class="num"><?= $until === null ? __('illimite') : e($until) . ($daysLeft !== null ? ' (' . (int) $daysLeft . __('jour_s_3') : '') ?></dd></div>
    </dl>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/subscription')) ?>" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-6"><label class="form-label"><?= e(__('montant_paye')) ?></label><input class="form-control num" type="number" name="amount" min="0" required></div>
      <div class="col-6"><label class="form-label"><?= e(__('date_de_paiement')) ?></label><input class="form-control" type="date" name="paid_at" value="<?= e(today()) ?>" required></div>
      <div class="col-6"><label class="form-label"><?= e(__('valide_jusqu_au')) ?></label><input class="form-control" type="date" name="until" value="<?= e($suggest) ?>" required></div>
      <div class="col-6"><label class="form-label"><?= e(__('mode')) ?></label><input class="form-control" name="method" maxlength="40" placeholder="<?= e(__('especes_bankily_masrvi')) ?>"></div>
      <div class="col-12"><input class="form-control" name="note" maxlength="255" placeholder="<?= e(__('remarque_facultatif')) ?>"></div>
      <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-plus-circle"></i> <?= e(__('enregistrer_le_paiement_et_prolonger_la')) ?></button></div>
    </form>
    <?php if ($subs): ?>
      <table class="table table-sm mt-3 mb-0">
        <thead><tr><th><?= e(__('paiement_2')) ?></th><th><?= e(__('jusqu_au_2')) ?></th><th class="num"><?= e(__('montant')) ?></th><th></th></tr></thead>
        <tbody><?php foreach ($subs as $b): ?>
          <tr><td class="num"><?= e($b['paid_at']) ?></td><td class="num"><?= e($b['period_to']) ?></td><td class="num"><?= money($b['amount'], false) ?></td>
            <td class="text-end"><form method="post" action="<?= e(url('/platform/subscriptions/' . $b['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_ce_paiement_la_date_de')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form></td></tr>
        <?php endforeach; ?></tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <header class="panel-head"><h2><?= e(__('donnees_de_l_etablissement')) ?></h2></header>
    <form method="post" action="<?= e(url('/platform/schools/' . $s['id'])) ?>" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-12"><label class="form-label"><?= e(__('nom')) ?></label><input class="form-control" name="name" required maxlength="150" value="<?= e($s['name']) ?>"></div>
      <div class="col-12"><label class="form-label"><?= e(__('code_de_l_etablissement_connexion')) ?></label><input class="form-control num" name="code" required maxlength="20" dir="ltr" pattern="[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]" value="<?= e($s['code']) ?>">
        <div class="form-text"><?= e(__('le_modifier_impose_de_communiquer_le')) ?></div></div>
      <div class="col-12"><label class="form-label"><?= e(__('nom_en_francais')) ?></label><input class="form-control" name="name_fr" dir="ltr" maxlength="150" value="<?= e($s['name_fr']) ?>"></div>
      <div class="col-6"><label class="form-label"><?= e(__('ville')) ?></label><input class="form-control" name="city" maxlength="80" value="<?= e($s['city']) ?>"></div>
      <div class="col-6"><label class="form-label"><?= e(__('telephone')) ?></label><input class="form-control num" name="phone" maxlength="40" dir="ltr" value="<?= e($s['phone']) ?>"></div>
      <div class="col-6"><label class="form-label"><?= e(__('e_mail')) ?></label><input class="form-control" name="email" maxlength="120" dir="ltr" value="<?= e($s['email']) ?>"></div>
      <div class="col-6"><label class="form-label"><?= e(__('cycle')) ?></label><select class="form-select" name="stage"><?php foreach (App\Models\Curriculum::stages() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $s['stage']) ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label"><?= e(__('notes_internes')) ?></label><textarea class="form-control" name="notes" rows="2" maxlength="2000"><?= e($s['notes']) ?></textarea></div>
      <div class="col-12"><button class="btn btn-outline-primary"><?= e(__('enregistrer')) ?></button></div>
    </form>
  </section>

  <section class="panel p-0">
    <h2 class="h6 fw-bold p-3 mb-0"><?= e(__('utilisateurs')) ?></h2>
    <table class="table align-middle mb-0 table-cards">
      <thead><tr><th><?= e(__('compte')) ?></th><th><?= e(__('role')) ?></th><th><?= e(__('derniere_connexion')) ?></th><th class="text-end"></th></tr></thead>
      <tbody><?php foreach ($users as $u): ?>
        <tr class="<?= (int) $u['is_active'] ? '' : 'row-muted' ?>">
          <td data-label="<?= e(__('compte')) ?>"><strong><?= e($u['full_name']) ?></strong><small class="d-block num" dir="ltr"><?= e($u['username']) ?></small></td>
          <td data-label="<?= e(__('role')) ?>"><?= e(role_label((int) $u['role_id'])) ?><?= (int) $u['is_tester'] ? ' <span class="chip">' . e(__('testeur')) . '</span>' : '' ?></td>
          <td data-label="<?= e(__('derniere_connexion')) ?>"><?= $u['last_login_at'] ? e(date_ar($u['last_login_at'], true)) : '—' ?></td>
          <td class="text-end actions">
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/reset')) ?>" class="d-inline" data-confirm="<?= e(__('generer_un_nouveau_mot_de_passe')) ?> <?= e($u['username']) ?><?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="<?= e(__('nouveau_mot_de_passe')) ?>"><i class="bi bi-key"></i></button></form>
            <form method="post" action="<?= e(url('/platform/users/' . $u['id'] . '/toggle')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="field" value="is_active"><button class="btn btn-sm btn-light" title="<?= (int) $u['is_active'] ? __('desactiver') : __('activer') ?>"><i class="bi <?= (int) $u['is_active'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
  </section>

  <section class="panel">
    <header class="panel-head"><h2><?= e(__('activite_recente')) ?></h2><a class="small" href="<?= e(url('/platform/audit', ['school_id' => $s['id']])) ?>"><?= e(__('tous')) ?></a></header>
    <?php if (!$activity): ?><p class="text-body-secondary mb-0"><?= e(__('aucune_activite_2')) ?></p><?php else: ?>
    <ul class="list-plain small">
      <?php foreach ($activity as $a): ?><li><span class="num"><?= e($a['created_at']) ?></span> · <?= e($a['full_name'] ?? '—') ?> · <?= e(App\Core\Audit::labels()[$a['action']] ?? $a['action']) ?> <?= e(App\Core\Audit::entities()[$a['entity']] ?? $a['entity']) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel mt-3">
  <h2 class="h6 fw-bold"><i class="bi bi-arrow-counterclockwise"></i> <?= e(__('restaurer_une_sauvegarde_2')) ?></h2>
  <p class="small text-muted"><?= e(__('televersez_le_fichier_de_sauvegarde_zip')) ?></p>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/backup')) ?>" enctype="multipart/form-data" class="d-flex gap-2 flex-wrap">
    <?= csrf_field() ?>
    <input class="form-control w-auto" type="file" name="file" accept=".zip,.gz,.json,application/zip,application/gzip" required>
    <button class="btn btn-outline-primary"><i class="bi bi-eye"></i> <?= e(__('apercu')) ?></button>
  </form>
</section>

<?php if ((int) array_values($stats)[0] === 0): ?>
<section class="panel danger-zone mt-3">
  <h2 class="h6 fw-bold text-danger"><?= e(__('supprimer_definitivement_l_etablissement')) ?></h2>
  <p class="small text-body-secondary"><?= e(__('possible_uniquement_pour_un_etablissemen')) ?></p>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/delete')) ?>" class="d-flex gap-2 flex-wrap" data-confirm="<?= e(__('supprimer_definitivement_l_etablissement_2')) ?>">
    <?= csrf_field() ?>
    <input class="form-control w-auto flex-grow-1" name="confirm_name" placeholder="<?= e($s['name']) ?>" required>
    <button class="btn btn-outline-danger"><?= e(__('suppression_definitive')) ?></button>
  </form>
</section>
<?php endif; ?>
