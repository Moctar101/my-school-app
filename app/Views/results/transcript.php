<?php
/** كشف درجات التعليم الأساسي (الصيغة الرسمية ثنائية اللغة) */
use App\Models\Curriculum;
use App\Models\Result;
$termFr = [1 => '1er trimestre', 2 => '2è trimestre', 3 => '3è trimestre'];
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, $v == (int) $v ? 0 : 2);
$scale = $sheet['scale'];
?>
<?php if (empty($bulk)): ?>
<div class="no-print term-switch">
  <?php foreach (Result::TERMS as $t => $tl): ?>
    <a class="pbtn<?= $t === $term ? ' primary' : '' ?>" href="<?= e(url('/results/transcript/' . $student['id'], ['term' => $t, 'year_id' => $class['school_year_id']])) ?>">الفصل <?= e($tl) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="sheet transcript">
  <div class="tr-frame">
    <table class="tr-head"><tr>
      <td class="tr-ar">الجمهورية الإسلامية الموريتانية<br>شرف - إخاء - عدل<br>وزارة التهذيب الوطني وإصلاح النظام التعليمي<br>
        <span class="tr-fill">الإدارة الجهوية للتهذيب: <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill">مفتشية المقاطعة: <?= e(setting('iden') ?: '..................') ?></span><br>
        <span class="tr-fill">المدرسة: <?= e(setting('school_name')) ?></span></td>
      <td class="tr-mid"><img src="<?= e(url('/logo')) ?>" alt="" class="tr-logo">
        <div class="tr-title">كشف درجات الفصل <?= e(term_label($term)) ?></div>
        <div>Relevé de notes — <?= e($termFr[$term] ?? '') ?></div><div><?= e($yearName) ?></div></td>
      <td class="tr-fr" dir="ltr">République Islamique de Mauritanie<br>Honneur - Fraternité - Justice<br>Ministère de l'Éducation Nationale et de la Réforme du SE<br>
        <span class="tr-fill">DREN : <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill">IDEN : <?= e(setting('iden') ?: '..................') ?></span><br>
        <span class="tr-fill">École : <?= e(setting('school_name_fr') ?: setting('school_name')) ?></span></td>
    </tr></table>

    <table class="tr-student"><tr>
      <td>الاسم: <b><?= e($student['full_name']) ?></b></td>
      <td>الرقم: <b class="num"><?= e($student['school_number']) ?></b></td>
      <td>القسم: <b><?= e(Curriculum::LEVELS[$class['level_code'] ?? ''] ?? $class['name']) ?></b></td>
    </tr></table>

    <table class="tr-grades">
      <thead><tr><th>المواد</th><th>الدرجات</th><th dir="ltr">Notes</th><th dir="ltr">Matières</th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s): $sc = $detail[(int) $s['id']]['score'] ?? null; ?>
        <tr><td><?= e($s['name_ar']) ?></td><td class="num"><?= $fmt($sc) ?> / <?= num($s['max_score']) ?></td>
          <td class="num" dir="ltr"><?= $fmt($sc) ?> / <?= num($s['max_score']) ?></td><td dir="ltr"><?= e($s['name_fr'] ?? '') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td>المجموع</td><td class="num"><?= $mine ? $fmt($mine['total']) : '' ?> / <?= num($sheet['sumMax']) ?></td><td dir="ltr">Total</td>
        <td>الرتبة</td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td><td dir="ltr">Rang</td></tr>
      <?php foreach (Result::TERMS as $t => $tl): $td = $termData[$t] ?? null; ?>
      <tr<?= $t === $term ? ' class="tr-current"' : '' ?>>
        <td>معدل الفصل <?= $t ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">ناقص</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '') . ' / ' . num($scale) ?></td><td dir="ltr">M. <?= e($termFr[$t]) ?></td>
        <?php if ($t === 1): ?><td rowspan="3">المعدل العام</td><td rowspan="3" class="num big"><?= $general !== null ? num($general, 2) : '' ?> / <?= num($scale) ?></td><td rowspan="3" dir="ltr">Moyenne générale</td><?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <tr><td colspan="3">الغيابات: <?= (int) $absences ?></td><td colspan="3"><?php if ($showAnnual): ?>القرار: <b><?= e($decision ?? Result::PENDING) ?></b><?php endif; ?></td></tr>
      <tr><td colspan="6" class="tr-notes">الملاحظات / Observations: <?php if ($mine && $mine['incomplete']): ?><b>ناقص / Incomplet</b>: <?= (int) $mine['missing'] ?> مادة بلا درجة.<?php else: ?><?= e(Result::appreciation($mine['avg'] ?? null, $scale, true)) ?><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td>المعلم<br><span dir="ltr">L'enseignant</span></td>
      <td>المدير<br><span dir="ltr">Le directeur</span><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
    </tr></table>
  </div>
</div>
