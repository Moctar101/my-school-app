<div class="page-head">
  <div>
    <h1><?= e(__('bonjour_3')) ?> <?= e($me['full_name']) ?></h1>
    <p><?= e(__('vos_classes_et_les_matieres_de')) ?></p>
  </div>
</div>

<?php if (!$byClass): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-easel', 'title' => __('aucune_affectation_pour_l_instant'), 'text' => __('le_directeur_vous_affecte_vos_classes_2')]) ?>
<?php else: ?>
<div class="teacher-grid">
  <?php foreach ($byClass as $classId => $c): ?>
    <section class="panel teacher-card">
      <h2 class="h6"><i class="bi bi-people"></i> <?= e($c['name']) ?> <small class="text-muted num">(<?= (int) $c['count'] ?>)</small></h2>
      <ul class="teacher-subjects">
        <?php foreach ($c['subjects'] as $a): ?>
          <li>
            <span class="fw-semibold"><?= e($a['subject_name']) ?></span>
            <span class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/teacher/attendance', ['a' => $a['id']])) ?>"><i class="bi bi-calendar2-check"></i> <?= e(__('absences')) ?></a>
              <a class="btn btn-sm btn-primary" href="<?= e(url('/teacher/grades', ['a' => $a['id']])) ?>"><i class="bi bi-pencil-square"></i> <?= e(__('notes')) ?></a>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3 mt-1">
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6"><i class="bi bi-calendar-day"></i> <?= e(__('seances_du_jour_enregistrees')) ?></h2>
      <?php if (!$today): ?>
        <p class="text-muted small mb-0"><?= e(__('aucune_seance_enregistree_aujourd_hui')) ?></p>
      <?php else: ?>
        <ul class="list-unstyled mb-0 small">
          <?php foreach ($today as $t): ?>
            <li class="py-1 border-bottom"><b><?= e(period_name((string) $t['period'])) ?></b> · <?= e($t['class_name']) ?><?= $t['subject_name'] ? ' · ' . e($t['subject_name']) : '' ?>
              — <span class="text-danger num"><?= (int) $t['absent'] ?></span> <?= e(__('absent')) ?><?= (int) $t['late'] ? e(__('p23')) . '<span class="num">' . (int) $t['late'] . '</span> ' . e(__('en_retard')) : '' ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <div class="col-md-6">
    <section class="panel h-100">
      <h2 class="h6"><i class="bi bi-lock"></i> <?= e(__('delais_de_saisie_des_notes')) ?></h2>
      <ul class="list-unstyled mb-0 small">
        <?php foreach ($locks as $t => $d): ?>
          <li class="py-1"><?= e(__('trimestre_2')) ?> <?= e(term_label($t)) ?>:
            <?php if ($d === null): ?><span class="text-muted"><?= e(__('ouvert')) ?></span>
            <?php elseif (today() > $d): ?><span class="chip chip-muted"><i class="bi bi-lock-fill"></i> <?= e(__('verrouille_depuis_le')) ?> <?= e(date_ar($d)) ?></span>
            <?php else: ?><span class="chip chip-good"><?= e(__('jusqu_au_2')) ?> <?= e(date_ar($d)) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
