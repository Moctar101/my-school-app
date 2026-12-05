<?php
/** بطاقة نتائج الإعدادي والثانوي (فرضان + امتحان، بالضوارب) */
use App\Models\Curriculum;
use App\Models\Result;
$detail = $mine['detail'] ?? [];
$fmt = static fn($v) => $v === null ? '' : num($v, 2);
$sumCoef = 0;
$sumProd = 0;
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
        <span class="tr-fill">المؤسسة: <?= e(setting('school_name')) ?></span></td>
      <td class="tr-mid"><img src="<?= e(url('/logo')) ?>" alt="" class="tr-logo">
        <div class="tr-title">بطاقة نتائج الفصل <?= e(term_label($term)) ?></div><div>Bulletin de notes</div><div><?= e($yearName) ?></div></td>
      <td class="tr-fr" dir="ltr">République Islamique de Mauritanie<br>Honneur - Fraternité - Justice<br>Ministère de l'Éducation Nationale<br>
        <span class="tr-fill">DREN : <?= e(setting('dren') ?: '..................') ?></span><br>
        <span class="tr-fill">Établissement : <?= e(setting('school_name_fr') ?: setting('school_name')) ?></span></td>
    </tr></table>

    <table class="tr-student"><tr>
      <td>الاسم: <b><?= e($student['full_name']) ?></b></td>
      <td>الرقم: <b class="num"><?= e($student['school_number']) ?></b></td>
      <td>القسم: <b><?= e(Curriculum::levelLabel($class['level_code'], $class['series'])) ?></b></td>
    </tr></table>

    <table class="tr-grades">
      <thead><tr><th>المادة</th><th>الفرض 1</th><th>الفرض 2</th><th>معدل الفروض</th><th>الامتحان</th><th>معدل المادة</th><th>الضارب</th><th>المعدل × الضارب</th><th>التقدير</th></tr></thead>
      <tbody>
      <?php foreach ($sheet['plan'] as $s):
        $d = $detail[(int) $s['id']] ?? ['f1' => null, 'f2' => null, 'dev' => null, 'comp' => null, 'avg' => null];
        $coef = (float) $s['coefficient'];
        $prod = $d['avg'] === null ? null : $d['avg'] * $coef;
        if ($prod !== null) { $sumCoef += $coef; $sumProd += $prod; } ?>
        <tr>
          <td><?= e($s['name_ar']) ?></td>
          <td class="num"><?= $fmt($d['f1']) ?></td><td class="num"><?= $fmt($d['f2']) ?></td><td class="num"><?= $fmt($d['dev']) ?></td>
          <td class="num"><?= $fmt($d['comp']) ?></td><td class="num"><b><?= $fmt($d['avg']) ?></b></td>
          <td class="num"><?= num($coef, $coef == (int) $coef ? 0 : 1) ?></td><td class="num"><?= $fmt($prod) ?></td>
          <td><?= e(Result::appreciation($d['avg'], 20)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="tr-current"><td>المجموع</td><td colspan="5"></td><td class="num"><?= num($sumCoef, fmod($sumCoef, 1.0) == 0.0 ? 0 : 1) ?></td><td class="num"><?= num($sumProd, 2) ?></td><td></td></tr>
      </tbody>
    </table>

    <table class="tr-summary">
      <tr><td>معدل الفصل</td><td class="num big"><?php if ($mine && $mine['incomplete']): ?><span class="incomplete">ناقص</span><?php else: ?><?= $mine && $mine['avg'] !== null ? num($mine['avg'], 2) : '' ?> / 20<?php endif; ?></td>
        <td>الرتبة</td><td class="num"><?= $mine && $mine['rank'] ? $mine['rank'] . ' / ' . $mine['count'] : '—' ?></td>
        <td>الغيابات</td><td class="num"><?= (int) $absences ?></td></tr>
      <tr>
        <?php foreach (Result::TERMS as $t => $tl): $td = $termData[$t] ?? null; ?>
          <td>الفصل <?= e($tl) ?></td><td class="num"><?= $td && $td['incomplete'] ? '<span class="incomplete">ناقص</span>' : ($td && $td['avg'] !== null ? num($td['avg'], 2) : '—') ?></td>
        <?php endforeach; ?>
      </tr>
      <?php if ($showAnnual): ?>
      <tr><td colspan="2">المعدل السنوي</td><td colspan="2" class="num big"><?= $general !== null ? num($general, 2) : '—' ?> / 20</td>
        <td>القرار</td><td><b><?= e($decision ?? Result::PENDING) ?></b></td></tr>
      <?php endif; ?>
      <tr><td colspan="6" class="tr-notes">ملاحظات مجلس القسم: <?php if ($mine && $mine['incomplete']): ?><b>ناقص</b>: لم تُدخل درجات <?= (int) $mine['missing'] ?> مادة، فلا معدل ولا رتبة لهذا الفصل.<?php else: ?><?= e(Result::appreciation($mine['avg'] ?? null, 20)) ?><?php endif; ?></td></tr>
    </table>

    <table class="tr-signs"><tr>
      <td>الأستاذ الرئيسي<br><span dir="ltr">Professeur principal</span></td>
      <td>المدير<br><span dir="ltr">Le directeur</span><?php if (setting('director_name')): ?><br><b><?= e(setting('director_name')) ?></b><?php endif; ?></td>
      <td>ولي الأمر<br><span dir="ltr">Le parent</span></td>
    </tr></table>
  </div>
</div>
