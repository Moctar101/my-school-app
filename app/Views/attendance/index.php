<?php
$q = array_filter(['from' => $f['from'], 'to' => $f['to'], 'class_id' => $f['class_id'] ?: null, 'q' => $f['q'], 'status' => $f['status']]);
$labels = App\Controllers\AttendanceController::statuses();
$chip = ['absent' => 'chip-bad', 'excused' => '', 'late' => 'chip-muted'];
?>
<div class="page-head">
  <div>
    <h1><?= e(__('registre_des_absences_des_eleves')) ?></h1>
    <p><?= e(__('du')) ?> <?= e(date_ar($f['from'])) ?> <?= e(__('au')) ?> <?= e(date_ar($f['to'])) ?> · <?= num($counts['absent'] ?? 0) ?> <?= e(__('absence_s')) ?> <?= num($counts['excused'] ?? 0) ?> <?= e(__('justifiee_s')) ?> <?= num($counts['late'] ?? 0) ?> <?= e(__('retard_s')) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('/attendance/export', $q)) ?>"><i class="bi bi-filetype-csv"></i><span class="d-none d-sm-inline"> <?= e(__('exporter')) ?></span></a>
    <a class="btn btn-primary" href="<?= e(url('/attendance/roll')) ?>"><i class="bi bi-calendar2-check"></i> <?= e(__('saisie_des_absences')) ?></a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/attendance')) ?>">
  <div class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="<?= e(__('nom_ou_matricule_de_l_eleve')) ?>" aria-label="<?= e(__('rechercher')) ?>"></div>
  <select name="class_id" class="form-select" data-autosubmit aria-label="<?= e(__('classe')) ?>">
    <option value=""><?= e(__('toutes_les_classes')) ?></option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $f['class_id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="status" class="form-select" data-autosubmit aria-label="<?= e(__('type')) ?>">
    <option value=""><?= e(__('tous_les_types')) ?></option>
    <?php foreach ($labels as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($k, $f['status']) ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <label class="date-field"><span><?= e(__('du')) ?></span><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></label>
  <label class="date-field"><span><?= e(__('au')) ?></span><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></label>
  <button class="btn btn-secondary"><?= e(__('afficher')) ?></button>
</form>

<div class="grid-main-side">
  <section>
    <?php if (!$records): ?>
      <?php App\Core\View::partial('empty', ['icon' => 'bi-calendar2-check', 'title' => __('aucune_absence_sur_cette_periode')]) ?>
    <?php else: ?>
    <div class="panel p-0">
      <table class="table align-middle mb-0 table-cards">
        <thead><tr><th><?= e(__('date')) ?></th><th><?= e(__('eleve')) ?></th><th><?= e(__('periode_seance_2')) ?></th><th><?= e(__('type')) ?></th><th><?= e(__('remarque')) ?></th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($records as $r): ?>
          <tr>
            <td data-label="<?= e(__('date')) ?>" class="text-nowrap"><?= e(weekday_ar($r['date'])) ?> <span class="num"><?= e($r['date']) ?></span></td>
            <td data-label="<?= e(__('eleve')) ?>"><a href="<?= e(url('/students/' . $r['student_id'])) ?>"><?= e($r['full_name']) ?></a><small class="d-block text-body-secondary"><?= e($r['class_name']) ?></small>
              <?php if ($r['wa_phone']): ?><a class="small num" href="tel:<?= e($r['wa_phone']) ?>"><i class="bi bi-telephone"></i> <?= e($r['wa_phone']) ?></a><?php endif; ?>
              <?php if ($r['status'] !== 'excused' && ($wa = wa_link($r['wa_phone'], fill_template((string) setting('wa_absence', ''), ['guardian' => $r['wa_name'] ?? '', 'student' => $r['full_name'], 'class' => $r['class_name'], 'date' => weekday_ar($r['date']) . ' ' . $r['date'] . ($r['status'] === 'late' ? __('retard') : ''), 'school' => school_name()])))): ?>
                <a class="small text-success ms-1" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="<?= e(__('avertir_le_parent_par_whatsapp')) ?>"><i class="bi bi-whatsapp"></i> <?= e(__('avis')) ?></a><?php endif; ?></td>
            <td data-label="<?= e(__('periode')) ?>"><?= e(period_name((string) $r['period'])) ?><?= $r['subject_name'] ? ' · ' . e($r['subject_name']) : '' ?></td>
            <td data-label="<?= e(__('type')) ?>"><span class="chip <?= e($chip[$r['status']] ?? '') ?>"><?= e($labels[$r['status']] ?? $r['status']) ?></span></td>
            <td data-label="<?= e(__('remarque')) ?>"><?= e($r['note'] ?: '—') ?></td>
            <td class="text-end actions">
              <form method="post" action="<?= e(url('/attendance/' . $r['id'] . '/delete')) ?>" data-confirm="<?= e(__('supprimer_cet_enregistrement')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="<?= e(__('supprimer')) ?>"><i class="bi bi-trash"></i></button></form>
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
    <h2 class="h6 fw-bold"><?= e(__('les_plus_absents_sur_la_periode')) ?></h2>
    <?php if (!$top): ?><p class="small text-body-secondary mb-0"><?= e(__('aucune_donnee')) ?></p><?php else: ?>
    <ol class="rank-list">
      <?php foreach ($top as $t): ?>
        <li><a href="<?= e(url('/students/' . $t['id'])) ?>"><?= e($t['full_name']) ?></a><small><?= e($t['class_name']) ?></small><b class="num"><?= (int) $t['n'] ?></b></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </aside>
</div>
