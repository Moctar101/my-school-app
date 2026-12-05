<div class="page-head">
  <div>
    <h1><?= e(__('restaurer_une_sauvegarde_2')) ?></h1>
    <p><?= e(__('etablissement_2')) ?> <b><?= e($s['name']) ?></b> · <?= e(__('code_2')) ?> <b class="num ltr"><?= e($s['code']) ?></b>. <?= e(__('la_restauration_remplace_toutes_les_donn')) ?></p>
  </div>
  <div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/platform/schools/' . $s['id'])) ?>"><i class="bi bi-arrow-right"></i> <?= e(__('etablissement')) ?></a></div>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= nl2br(e($error)) ?></div>
<?php else: ?>
  <section class="panel mb-3">
    <h2 class="h6"><?= e(__('sauvegarde_2')) ?></h2>
    <p class="mb-0"><?= e(__('etablissement_3')) ?> <b><?= e($meta['school']['name']) ?></b> <?= e(__('code_3')) ?> <span class="num ltr"><?= e($meta['school']['code']) ?></span>)
      · <?= e(__('creee_le')) ?> <span class="num"><?= e($meta['created_at']) ?></span> · <span class="num"><?= (int) $meta['files'] ?></span> <?= e(__('fichier_s_photo')) ?></p>
  </section>

  <?php if ($problems): ?>
    <div class="alert alert-danger"><b><?= e(__('restauration_impossible')) ?></b><ul class="mb-0"><?php foreach ($problems as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <section class="panel p-0 mb-3">
    <table class="table align-middle mb-0">
      <thead><tr><th><?= e(__('donnees')) ?></th><th class="num"><?= e(__('actuellement')) ?></th><th class="num"><?= e(__('apres_restauration')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($labels as $t => $label): $n = $current[$t] ?? 0; $after = $counts[$t] ?? 0; ?>
        <tr<?= $after !== $n ? ' class="row-changed"' : '' ?>><td><?= e($label) ?></td><td class="num"><?= num($n) ?></td><td class="num"><b><?= num($after) ?></b></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <?php if (!$problems): ?>
  <form method="post" action="<?= e(url('/platform/schools/' . $s['id'] . '/restore')) ?>" class="panel border-danger">
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <p class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle"></i> <?= e(__('tout_ce_qui_a_ete_ajoute')) ?></p>
    <label class="form-label" for="cc"><?= e(__('pour_confirmer_saisissez_le_code_de_2')) ?> <b class="num ltr"><?= e($s['code']) ?></b></label>
    <div class="d-flex gap-2 flex-wrap">
      <input class="form-control w-auto" id="cc" name="confirm_code" dir="ltr" autocomplete="off" required>
      <button class="btn btn-danger"><i class="bi bi-arrow-counterclockwise"></i> <?= e(__('restaurer_la_sauvegarde')) ?></button>
    </div>
  </form>
  <?php endif; ?>
<?php endif; ?>
