<div class="sheet">
  <?php App\Core\View::partial('print_header', [
      'docTitle' => __('liste_des_eleves') . ($class ? ' — ' . $class['name'] : ''),
      'docSub' => __('annee_scolaire_2') . (App\Models\SchoolYear::current()['name'] ?? '') . ' · ' . count($students) . __('eleve_s_2') . date_ar(today()),
  ]) ?>
  <table class="doc-table">
    <thead><tr><th>#</th><th><?= e(__('matricule')) ?></th><th><?= e(__('nom_complet')) ?></th><th><?= e(__('sexe')) ?></th><th><?= e(__('date_de_naissance')) ?></th><?php if (!$class): ?><th><?= e(__('classe')) ?></th><?php endif; ?><th><?= e(__('telephone_du_parent')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($students as $i => $s): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td class="num"><?= e($s['school_number']) ?></td>
        <td class="text-start"><?= e($s['full_name']) ?></td>
        <td><?= e(gender_label($s['gender'])) ?></td>
        <td class="num"><?= e($s['birth_date'] ?: '—') ?></td>
        <?php if (!$class): ?><td><?= e($s['class_name']) ?></td><?php endif; ?>
        <td class="num"><?= e(primary_guardian($s)['phone'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php
    $m = count(array_filter($students, static fn($s) => $s['gender'] === 'male'));
  ?>
  <p class="doc-summary"><?= e(__('total_2')) ?> <?= count($students) ?> · <?= e(__('garcons_3')) ?> <?= $m ?> · <?= e(__('filles_2')) ?> <?= count($students) - $m ?></p>
  <div class="signs"><div><?= e(__('signature_du_directeur')) ?></div><div><?= e(__('signature_du_surveillant')) ?></div></div>
</div>
