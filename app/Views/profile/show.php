<?php $u = user(); ?>
<div class="page-head"><div><h1><?= e(__('mon_compte')) ?></h1><p><?= e($u['full_name']) ?> · <span dir="ltr"><?= e($u['username']) ?></span> · <?= e(role_label($u['role_id'])) ?></p></div></div>
<div class="grid-2 align-start">
  <form method="post" action="<?= e(url('/profile/password')) ?>" class="form-card" autocomplete="off">
    <?= csrf_field() ?>
    <h2 class="h6 fw-bold mb-3"><?= e(__('changer_le_mot_de_passe')) ?></h2>
    <div class="mb-3"><label class="form-label" for="cp"><?= e(__('mot_de_passe_actuel')) ?></label><input class="form-control" type="password" id="cp" name="current_password" required dir="ltr" autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label" for="np"><?= e(__('nouveau_mot_de_passe_2')) ?></label><input class="form-control" type="password" id="np" name="password" required minlength="8" dir="ltr" autocomplete="new-password"><div class="form-text">8 <?= e(__('caracteres_au_moins_melant_lettres_et_2')) ?></div></div>
    <div class="mb-3"><label class="form-label" for="np2"><?= e(__('confirmer_le_mot_de_passe')) ?></label><input class="form-control" type="password" id="np2" name="password_confirmation" required dir="ltr" autocomplete="new-password"></div>
    <button class="btn btn-primary"><?= e(__('changer_le_mot_de_passe')) ?></button>
  </form>
  <section class="panel">
    <h2 class="h6 fw-bold mb-3"><?= e(__('dernieres_connexions')) ?></h2>
    <?php if (!$logins): ?><p class="small text-body-secondary mb-0"><?= e(__('aucune_donnee')) ?></p><?php else: ?>
    <ul class="list-plain">
      <?php foreach ($logins as $l): ?>
        <li class="<?= $l['action'] === 'login_failed' ? 'text-danger' : '' ?>"><?= $l['action'] === 'login_failed' ? __('tentative_echouee') : __('connexion_reussie') ?> · <span class="num"><?= e($l['created_at']) ?></span> · <span class="num" dir="ltr"><?= e($l['ip']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="small text-body-secondary mt-2 mb-0"><?= e(__('si_vous_voyez_une_connexion_inconnue')) ?></p>
    <?php endif; ?>
  </section>
  <section class="panel" id="devices">
    <h2 class="h6 fw-bold mb-1"><?= e(__('se_souvenir_de_moi_sur_les')) ?></h2>
    <p class="small text-body-secondary"><?= e(__('appareils_qui_se_connectent_sans_mot')) ?></p>
    <?php if (!$devices): ?><p class="small mb-0"><?= e(__('aucun_appareil_memorise_activez_se_souve')) ?></p><?php else: ?>
    <ul class="list-plain">
      <?php foreach ($devices as $d): $isCur = $d['selector'] === $current; ?>
        <li class="d-flex justify-content-between align-items-center gap-2 py-1">
          <span><i class="bi bi-phone"></i> <b dir="ltr"><?= e($d['device'] ?: '?') ?></b><?= $isCur ? ' <span class="chip chip-good">' . e(__('lbl.this_device')) . '</span>' : '' ?>
            <br><small class="text-body-secondary"><?= e(__('depuis')) ?> <?= e(date_ar($d['created_at'])) ?> · <?= e(__('derniere_utilisation')) ?> <?= $d['last_used_at'] ? e(date_ar($d['last_used_at'], true)) : '—' ?> · <?= e(__('expire_le')) ?> <?= e(date_ar($d['expires_at'])) ?></small></span>
          <form method="post" action="<?= e(url('/profile/devices/' . (int) $d['id'] . '/revoke')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><?= e(__('annuler')) ?></button></form>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (count($devices) > 1): ?>
      <form method="post" action="<?= e(url('/profile/devices/revoke-all')) ?>" class="mt-2"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> <?= e(__('annuler_sur_tous_les_appareils')) ?></button></form>
    <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
