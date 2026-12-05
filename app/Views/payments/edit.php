<?php use App\Models\Fee;
$label = Fee::lineLabel($p); ?>
<div class="page-head">
  <div>
    <a class="back-link" href="<?= e(url('/payments', ['class_id' => $p['class_id']])) ?>"><i class="bi bi-arrow-right"></i> <?= e(__('frais_4')) ?> <?= e($p['class_name']) ?></a>
    <h1><?= e($label) ?></h1>
    <p><a href="<?= e(url('/students/' . $p['student_id'])) ?>"><?= e($p['full_name']) ?></a> · <?= e(__('n_de_recu')) ?> <span class="num">R-<?= str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT) ?></span></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/payments/receipt', ['ids' => $p['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> <?= e(__('imprimer_le_recu')) ?></a>
  </div>
</div>

<div class="grid-main-side">
  <form method="post" action="<?= e(url('/payments/' . $p['id'])) ?>" class="form-card">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-sm-4"><label class="form-label" for="amount"><?= e(__('montant_mru')) ?></label><input class="form-control num" type="number" min="1" id="amount" name="amount" required value="<?= e((float) $p['amount']) ?>"></div>
      <div class="col-sm-4"><label class="form-label" for="paid_at"><?= e(__('date_de_paiement')) ?></label><input class="form-control" type="date" id="paid_at" name="paid_at" required max="<?= e(today()) ?>" value="<?= e($p['paid_at']) ?>"></div>
      <div class="col-sm-4"><label class="form-label" for="method"><?= e(__('mode_de_paiement')) ?></label><select class="form-select" id="method" name="method"><?php foreach (Fee::methods() as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $p['method'] ?: 'cash') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-sm-6"><label class="form-label" for="reference"><?= e(__('reference_de_l_operation')) ?></label><input class="form-control num" dir="ltr" id="reference" name="reference" maxlength="60" value="<?= e($p['reference']) ?>"></div>
      <div class="col-sm-6"><label class="form-label" for="note"><?= e(__('remarque')) ?></label><input class="form-control" id="note" name="note" maxlength="255" value="<?= e($p['note']) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary"><?= e(__('enregistrer_la_modification')) ?></button></div>
  </form>
  <aside class="panel danger-zone">
    <h2 class="h6 fw-bold"><?= e(__('supprimer_le_paiement')) ?></h2>
    <p class="small text-body-secondary"><?= e(__('la_suppression_est_enregistree_dans_le')) ?></p>
    <form method="post" action="<?= e(url('/payments/' . $p['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_un_paiement')) ?> <?= e($label) ?> <?= e(__('pour_2')) ?> <?= e($p['full_name']) ?><?= e(__('p595')) ?>">
      <?= csrf_field() ?><button class="btn btn-outline-danger w-100"><i class="bi bi-trash"></i> <?= e(__('supprimer_le_paiement')) ?></button>
    </form>
  </aside>
</div>
