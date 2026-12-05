<?php
$age = $s['birth_date'] ? (int) ((time() - strtotime($s['birth_date'])) / (365.25 * 86400)) : null;
$tabs = ['info' => __('donnees')];
if (isset($paid)) { $tabs['fees'] = __('frais_2'); }
if (isset($absences)) { $tabs['abs'] = __('absences_4') . count($absences) . ')'; $tabs['res'] = __('resultats'); }
?>
<?php $g = primary_guardian($s); $enrolledNow = (int) ($s['school_year_id'] ?? 0) === (int) $currentYearId; ?>
<a class="back-link" href="<?= e(url('/students', $s['archived_at'] ? ['status' => 'archived'] : ['class_id' => $s['class_id']])) ?>"><i class="bi bi-arrow-right"></i> <?= $s['archived_at'] ? __('archives_2') : __('eleves_de') . e($s['class_name'] ?? '') ?></a>

<section class="profile">
  <div class="profile-photo">
    <?php if ($s['photo']): ?>
      <img src="<?= e(url('/students/' . $s['id'] . '/photo')) ?>" alt="<?= e(__('photo_2')) ?> <?= e($s['full_name']) ?>">
    <?php else: ?>
      <span class="avatar xl <?= $s['gender'] === 'female' ? 'f' : '' ?>"><?= e(initials($s['full_name'])) ?></span>
    <?php endif; ?>
  </div>
  <div class="profile-main">
    <h1><?= e($s['full_name']) ?></h1>
    <p>
      <?php if (!empty($s['class_name'])): ?><span class="chip"><?= e($s['class_name']) ?><?= !$enrolledNow ? ' · ' . e($s['year_name']) : '' ?></span><?php endif; ?>
      <span class="chip num"><?= e(__('n_4')) ?> <?= e($s['school_number']) ?></span>
      <?php if ($s['archived_at']): ?>
        <span class="chip chip-muted"><?= e(__('archive_depuis_le')) ?> <?= e(date_ar(substr((string) $s['archived_at'], 0, 10))) ?><?= $s['archive_reason'] ? ' — ' . e($s['archive_reason']) : '' ?></span>
      <?php elseif (!$enrolledNow): ?>
        <span class="chip chip-muted"><?= e(__('non_inscrit_cette_annee')) ?></span>
      <?php endif; ?>
    </p>
  </div>
  <div class="profile-actions">
    <?php if (can([1, 2])): ?>
      <a class="btn btn-light" href="<?= e(url('/students/' . $s['id'] . '/edit')) ?>"><i class="bi bi-pencil"></i> <?= e(__('modifier')) ?></a>
      <a class="btn btn-light" href="<?= e(url('/results/transcript/' . $s['id'])) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text"></i> <?= e(__('bulletin_de_notes_2')) ?></a>
      <?php if (can([1])): ?><a class="btn btn-light" href="<?= e(url('/results/log', ['student_id' => $s['id']])) ?>"><i class="bi bi-clock-history"></i> <?= e(__('historique_des_notes')) ?></a><?php endif; ?>
      <a class="btn btn-light" href="<?= e(url('/attendance/notice/' . $s['id'])) ?>" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> <?= e(__('avis_d_absence')) ?></a>
    <?php endif; ?>
    <?php if (can([1, 3])): ?>
      <a class="btn btn-light" href="<?= e(url('/students/' . $s['id'] . '/statement')) ?>" target="_blank" rel="noopener"><i class="bi bi-journal-text"></i> <?= e(__('releve_de_compte_2')) ?></a>
    <?php endif; ?>
    <?php if ($wa = wa_link($g['phone'], __('bonjour') . $g['name'] . __('p23'))): ?>
      <a class="btn btn-whatsapp" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(__('ecrire_au_parent')) ?></a>
    <?php endif; ?>
    <?php if (can([1, 3]) && $enrolledNow && !$s['archived_at']): ?>
      <a class="btn btn-primary" href="<?= e(url('/payments/create', ['student_id' => $s['id']])) ?>"><i class="bi bi-cash-coin"></i> <?= e(__('enregistrer_un_paiement')) ?></a>
    <?php endif; ?>
    <?php if (can([1])): ?>
      <?php if (!$s['archived_at']): ?>
        <form method="post" action="<?= e(url('/students/' . $s['id'] . '/archive')) ?>" data-confirm="<?= e(__('archiver')) ?><?= e($s['full_name']) ?>»<?= e(__('il_disparait_des_listes_mais_garde')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="reason" value="">
          <button class="btn btn-outline-danger" type="submit"><i class="bi bi-archive"></i> <?= e(__('archiver_2')) ?></button>
        </form>
      <?php else: ?>
        <form method="post" action="<?= e(url('/students/' . $s['id'] . '/restore')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-outline-success" type="submit"><i class="bi bi-arrow-counterclockwise"></i> <?= e(__('restaurer')) ?></button>
        </form>
        <?php if ($purge[0]): ?>
          <form method="post" action="<?= e(url('/students/' . $s['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_2')) ?><?= e($s['full_name']) ?>» <?= e(__('definitivement_avec_ses_absences_et_ses')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash"></i> <?= e(__('suppression_definitive')) ?></button>
          </form>
        <?php else: ?>
          <span class="small text-body-secondary align-self-center"><i class="bi bi-info-circle"></i> <?= e($purge[1]) ?></span>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php if (!$enrolledNow && !$s['archived_at'] && can([1, 2]) && $classes): ?>
  <form class="alert alert-warning d-flex flex-wrap gap-2 align-items-center mt-3" method="post" action="<?= e(url('/students/' . $s['id'] . '/enroll')) ?>">
    <?= csrf_field() ?>
    <span><?= e(__('l_eleve_n_est_pas_inscrit_2')) ?></span>
    <select class="form-select w-auto" name="class_id" required aria-label="<?= e(__('classe')) ?>">
      <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary btn-sm" type="submit"><?= e(__('enregistrer_2')) ?></button>
  </form>
<?php endif; ?>

<ul class="nav nav-tabs mt-3" role="tablist">
  <?php $first = true; foreach ($tabs as $id => $label): ?>
    <li class="nav-item" role="presentation">
      <button class="nav-link<?= $first ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= e($id) ?>" type="button" role="tab"><?= e($label) ?></button>
    </li>
  <?php $first = false; endforeach; ?>
</ul>

<div class="tab-content panel tab-panel">
  <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
    <dl class="facts">
      <div><dt><?= e(__('sexe')) ?></dt><dd><?= e(gender_label($s['gender'])) ?></dd></div>
      <div><dt><?= e(__('date_de_naissance')) ?></dt><dd><?= e(date_ar($s['birth_date'])) ?><?= $age ? ' (' . $age . __('ans') : '' ?></dd></div>
      <div><dt><?= e(__('nni')) ?></dt><dd class="num"><?= e($s['national_id'] ?: '—') ?></dd></div>
      <div><dt><?= e(__('annee_scolaire')) ?></dt><dd><?= e($s['year_name'] ?? '—') ?></dd></div>
      <?php foreach (['' => 1, '2' => 2] as $k => $n): if ($n === 2 && empty($s['guardian2_name']) && empty($s['guardian2_phone'])) { continue; } ?>
        <div><dt><?= e(__('parent_tuteur')) ?> <?= $n === 1 ? __('premier') : __('second') ?><?= (int) $s['primary_guardian'] === $n ? ' <span class="chip chip-good">' . e(__('lbl.primary_guardian_chip')) . '</span>' : '' ?></dt>
          <dd><?= e($s["guardian{$k}_name"] ?: '—') ?><?= $s["guardian{$k}_relation"] ? ' (' . e(App\Models\Student::relations()[$s["guardian{$k}_relation"]] ?? '') . ')' : '' ?>
            <?php if ($s["guardian{$k}_phone"]): ?> · <a class="num" href="tel:<?= e($s["guardian{$k}_phone"]) ?>"><?= e($s["guardian{$k}_phone"]) ?></a><?php endif; ?></dd></div>
      <?php endforeach; ?>
      <div><dt><?= e(__('date_d_inscription')) ?></dt><dd><?= e(date_ar($s['registration_date'])) ?></dd></div>
    </dl>
    <?php if (count($history) > 0): ?>
      <h3 class="h6 fw-bold mt-3"><?= e(__('parcours_scolaire')) ?></h3>
      <ul class="list-plain">
        <?php foreach ($history as $h): ?>
          <li><strong><?= e($h['year_name']) ?></strong> · <?= e($h['class_name']) ?>
            <?php if ($h['annual_avg'] !== null): ?> · <?= e(__('moyenne')) ?> <span class="num ltr"><?= num($h['annual_avg'], 2) ?></span><?php endif; ?>
            <?php if ($h['decision']): ?> · <span class="chip"><?= e(App\Models\Result::decisionLabel($h['decision'])) ?></span><?php endif; ?>
            <?php if (can([1, 2])): ?> · <a href="<?= e(url('/results/transcript/' . $s['id'], ['year_id' => $h['school_year_id'], 'term' => 3])) ?>" target="_blank" rel="noopener"><?= e(__('bulletin_2')) ?></a><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <?php if (isset($paid)): ?>
  <div class="tab-pane fade" id="tab-fees" role="tabpanel">
    <?php
    $due = App\Models\Fee::due($s);
    $sum = array_sum(array_map(static fn($p) => (float) $p['amount'], $paid));
    $full = 0;
    foreach ($months as $m) {
        if (in_array(App\Models\Fee::status($due, (float) ($paid[$m['period']]['amount'] ?? 0)), ['paid', 'exempt'], true)) { $full++; }
    } ?>
    <p class="mb-3"><?= e(__('frais_mensuels_2')) ?> <strong><?= $due === null ? __('non_definis') : ($due > 0 ? money($due) : __('exonere')) ?></strong><?= $s['fee_note'] ? ' (' . e($s['fee_note']) . ')' : '' ?>
      · <?= e(__('complet')) ?> <strong><?= $full ?></strong> <?= e(__('du')) ?> <?= count($months) ?> <?= e(__('mois_paye')) ?> <strong><?= money($sum) ?></strong></p>
    <div class="month-grid">
      <?php foreach ($months as $m): $p = $paid[$m['period']] ?? null; $st = App\Models\Fee::status($due, (float) ($p['amount'] ?? 0)); ?>
        <?php if ($st === 'paid' || $st === 'exempt'): ?>
          <a class="month paid" href="<?= e($p ? url('/students/' . $s['id'] . '/statement') : '#') ?>" target="_blank" rel="noopener">
            <span><?= e($m['short']) ?></span><small><?= $st === 'exempt' ? __('exonere') : money($p['amount'], false) ?></small>
          </a>
        <?php else: ?>
          <a class="month due" href="<?= e(url('/payments/create', ['student_id' => $s['id'], 'period' => $m['period']])) ?>">
            <span><?= e($m['short']) ?></span><small><?= $st === 'partial' ? __('partiel_2') . money($p['amount'], false) : __('non_paye') ?></small>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (isset($absences)): ?>
  <div class="tab-pane fade" id="tab-abs" role="tabpanel">
    <?php if (!$absences): ?>
      <p class="text-body-secondary mb-0"><?= e(__('aucune_absence_enregistree_pour_cet_elev')) ?></p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($absences as $a): ?>
          <li><strong><?= e(weekday_ar($a['date'])) ?> <?= e(date_ar($a['date'])) ?></strong> · <?= e(period_name((string) $a['period'])) ?><?= !empty($a['subject_name']) ? ' (' . e($a['subject_name']) . ')' : '' ?>
            · <span class="chip"><?= e(App\Controllers\AttendanceController::statuses()[$a['status'] ?? 'absent'] ?? '') ?></span><?= $a['note'] ? ' — ' . e($a['note']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="tab-pane fade" id="tab-res" role="tabpanel">
    <?php if (!$resultsByTerm): ?>
      <p class="text-body-secondary mb-0"><?= e(__('aucun_resultat_enregistre_cette_annee')) ?></p>
    <?php else: ?>
      <?php foreach ($resultsByTerm as $term => $rows): ?>
        <h3 class="h6 fw-bold mt-2"><?= e(__('trimestre_2')) ?> <?= e(term_label($term)) ?></h3>
        <table class="table table-sm mb-3">
          <thead><tr><th><?= e(__('matiere')) ?></th><th><?= e(__('evaluation')) ?></th><th class="num"><?= e(__('note')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td><?= e(subject_name($r)) ?></td><td><?= e(App\Models\Curriculum::evalLabel($r['exam_type'])) ?></td><td class="num"><span class="ltr"><?= num($r['score'], 2) ?></span></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
