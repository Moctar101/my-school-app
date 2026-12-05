<?php
/** رأس الكشف الرسمي (عمود عربي وعمود فرنسي دائماً، كما في الوثائق الرسمية) وبيانات التلميذ
 * @var App\Core\DocLang $D */
use App\Core\Lang;
$col = static function (string $l) use ($primary): string {
    $g = static fn(string $k, array $v = []) => e(Lang::get($k, $v, $l));
    $out = $g('doc.rim') . '<br>' . $g('doc.motto') . '<br>' . $g('doc.ministry') . '<br>'
        . '<span class="tr-fill">' . $g('doc.dren', ['name' => setting('dren') ?: '..................']) . '</span><br>';
    if ($primary) {
        $out .= '<span class="tr-fill">' . $g('doc.iden', ['name' => setting('iden') ?: '..................']) . '</span><br>';
    }
    return $out . '<span class="tr-fill">' . $g('doc.school', ['name' => school_name('', null, $l)]) . '</span>';
};
$cells = [
    'ar' => '<td class="tr-ar" dir="rtl" lang="ar">' . $col('ar') . '</td>',
    'mid' => '<td class="tr-mid"><img src="' . e(url('/logo')) . '" alt="" class="tr-logo"><div class="tr-title">'
        . $D->tk($primary ? 'doc.releve' : 'doc.bulletin', ['term' => 'term.long.' . $term]) . '</div><div>'
        . $D->each(static fn($l) => Lang::get('doc.year', ['year' => $yearName], $l)) . '</div></td>',
    'fr' => '<td class="tr-fr" dir="ltr" lang="fr">' . $col('fr') . '</td>',
];
$order = $D->locale() === 'fr' ? ['fr', 'mid', 'ar'] : ['ar', 'mid', 'fr'];
?>
<table class="tr-head"><tr><?php foreach ($order as $c) { echo $cells[$c]; } ?></tr></table>

<table class="tr-student"><tr>
  <td><?= $D->t('doc.name') ?> <b><?= e($student['full_name']) ?></b></td>
  <td><?= $D->t('doc.number') ?> <b class="num"><?= e($student['school_number']) ?></b></td>
  <td><?= $D->t('doc.class') ?> <b><?= $D->each(static fn($l) => App\Models\Curriculum::levelLabel($class['level_code'], $class['series'], $l)) ?></b></td>
</tr></table>
