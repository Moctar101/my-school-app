<?php $q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'category' => $f['category'], 'q' => $f['q']]); ?>
<div class="page-head">
  <div>
    <h1><?= e(__('depenses')) ?></h1>
    <p><?= num($pg->total) ?> <?= e(__('depense_s_total')) ?> <strong><?= money($total) ?></strong></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/expenses/export', $q)) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal"
            data-fill="<?= json_attr(['_action' => url('/expenses'), '_title' => __('nouvelle_depense'), 'date' => today()]) ?>"><i class="bi bi-plus-lg"></i> <?= e(__('ajouter_une_depense')) ?></button>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/expenses')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="<?= e(__('rechercher_dans_les_remarques')) ?>" aria-label="<?= e(__('rechercher')) ?>"></div>
  <select name="category" class="form-select" data-autosubmit aria-label="<?= e(__('categorie')) ?>">
    <option value=""><?= e(__('toutes_les_categories')) ?></option>
    <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"<?= selected($c, $f['category']) ?>><?= e(expense_cat($c)) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>

<div class="grid-main-side">
  <section>
  <?php if (!$rows): ?>
    <?php App\Core\View::partial('empty', ['icon' => 'bi-wallet2', 'title' => __('aucune_depense_sur_cette_periode')]) ?>
  <?php else: ?>
    <div class="panel p-0">
      <table class="table align-middle mb-0 table-cards">
        <thead><tr><th><?= e(__('date')) ?></th><th><?= e(__('categorie')) ?></th><th class="num"><?= e(__('montant')) ?></th><th><?= e(__('remarques')) ?></th><th><?= e(__('saisie_par')) ?></th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td data-label="<?= e(__('date')) ?>" class="num"><?= e($r['date']) ?></td>
            <td data-label="<?= e(__('categorie')) ?>"><span class="chip"><?= e($r['category'] ? expense_cat($r['category']) : '—') ?></span></td>
            <td data-label="<?= e(__('montant')) ?>" class="num fw-semibold"><?= money($r['amount'], false) ?></td>
            <td data-label="<?= e(__('remarques')) ?>"><?= e($r['note'] ?: '—') ?></td>
            <td data-label="<?= e(__('saisie_par')) ?>"><?= e($r['recorded_by_name'] ?? '—') ?></td>
            <td class="text-end actions">
              <a class="btn btn-sm btn-light" href="<?= e(url('/expenses/' . $r['id'] . '/receipt')) ?>" target="_blank" rel="noopener" title="<?= e(__('recu')) ?>"><i class="bi bi-printer"></i></a>
              <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#expenseModal" title="<?= e(__('modifier')) ?>"
                      data-fill="<?= json_attr(['_action' => url('/expenses/' . $r['id']), '_title' => __('modifier_la_depense'), 'amount' => (float) $r['amount'], 'date' => $r['date'], 'category' => $r['category'], 'note' => $r['note']]) ?>"><i class="bi bi-pencil"></i></button>
              <form method="post" action="<?= e(url('/expenses/' . $r['id'] . '/delete')) ?>" class="d-inline" data-confirm="<?= e(__('supprimer_une_depense_de')) ?> <?= money($r['amount']) ?><?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php App\Core\View::partial('pagination', ['pg' => $pg]) ?>
  <?php endif; ?>
  </section>
  <aside class="panel">
    <h2 class="h6 fw-bold"><?= e(__('par_categorie')) ?></h2>
    <?php if (!$byCategory): ?><p class="small text-body-secondary mb-0"><?= e(__('aucune_donnee')) ?></p><?php else: ?>
      <ul class="bars">
        <?php foreach ($byCategory as $c): $pct = $total > 0 ? round($c['total'] / $total * 100) : 0; ?>
          <li><span><?= e($c['category'] ? expense_cat($c['category']) : __('sans_categorie')) ?></span><b class="num"><?= money($c['total'], false) ?></b><span class="meter" data-value="<?= (int) $pct ?>"><span></span></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <h2 class="h6 fw-bold mt-4"><?= e(__('categories')) ?></h2>
    <ul class="cat-list">
      <?php foreach ($catRows as $c): ?>
        <li><span><?= e(expense_cat($c['name'])) ?></span>
          <?php if ((int) $c['used'] === 0): ?>
            <form method="post" action="<?= e(url('/expenses/categories/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_la_categorie')) ?><?= e($c['name']) ?>»<?= e(__('p595')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger p-0" title="<?= e(__('supprimer')) ?>" aria-label="<?= e(__('supprimer')) ?> <?= e($c['name']) ?>"><i class="bi bi-x-lg"></i></button></form>
          <?php else: ?><small class="text-muted num"><?= (int) $c['used'] ?></small><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e(url('/expenses/categories')) ?>" class="d-flex gap-2 mt-2">
      <?= csrf_field() ?>
      <input class="form-control form-control-sm" name="name" maxlength="50" required placeholder="<?= e(__('nouvelle_categorie')) ?>" aria-label="<?= e(__('nouvelle_categorie')) ?>">
      <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-plus"></i> <?= e(__('ajouter')) ?></button>
    </form>
  </aside>
</div>

<div class="modal fade" id="expenseModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-modal-form>
    <?= csrf_field() ?>
    <div class="modal-header"><h2 class="modal-title h6" data-title><?= e(__('depense')) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('fermer')) ?>"></button></div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-6"><label class="form-label"><?= e(__('montant_mru')) ?></label><input class="form-control num" type="number" name="amount" min="1" step="1" required></div>
        <div class="col-6"><label class="form-label"><?= e(__('date')) ?></label><input class="form-control" type="date" name="date" required></div>
        <div class="col-12"><label class="form-label"><?= e(__('categorie')) ?></label>
          <select class="form-select" name="category" required>
            <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e(expense_cat($c)) ?></option><?php endforeach; ?>
          </select>
          <div class="form-text"><?= e(__('pour_une_categorie_absente_ajoutez_la')) ?></div></div>
        <div class="col-12"><label class="form-label"><?= e(__('remarques')) ?></label><textarea class="form-control" name="note" rows="2" maxlength="255"></textarea></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= e(__('annuler')) ?></button><button class="btn btn-primary"><?= e(__('enregistrer')) ?></button></div>
  </form></div>
</div>
