<?php use App\Models\Result; ?>
<div class="page-head">
  <div><h1>النتائج السنوية</h1><p><?= e(Result::annualFormula()) ?>، ولا قرار قبل اكتمالها · معدل الانتقال <?= $annual ? num($annual['pass'], 1) . ' من ' . num($annual['scale']) : '' ?> (من الإعدادات)</p></div>
  <?php if ($class): ?><div class="page-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/results/annual', ['class_id' => $class['id'], 'print' => 1])) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> طباعة</a></div><?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/results/annual')) ?>">
  <select name="class_id" class="form-select" data-autosubmit aria-label="القسم">
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $class['id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
</form>
<?php if (!$annual || !$annual['rows']): ?>
  <?php App\Core\View::partial('empty', ['icon' => 'bi-trophy', 'title' => 'لا بيانات']) ?>
<?php else:
  $rows = $annual['rows'];
  usort($rows, static fn($a, $b) => ($a['rank'] ?? 9999) <=> ($b['rank'] ?? 9999));
  $decided = array_filter($rows, static fn($r) => $r['decision'] !== null);
  $passN = count(array_filter($decided, static fn($r) => $r['decision'] === 'ينتقل'));
  $pending = count($rows) - count($decided);
?>
<?php if ($pending > 0): ?>
  <div class="alert alert-info" role="status"><i class="bi bi-info-circle"></i>
    <?= (int) $pending ?> تلميذ بلا قرار لأن معدلات الفصول الثلاثة لم تكتمل لهم. يظهر القرار والرتبة السنوية بعد إدخال درجات كل الفصول.</div>
<?php endif; ?>
<div class="kpis kpis-sm">
  <div class="kpi kpi-good"><span class="kpi-label">ينتقلون</span><span class="kpi-value"><?= $passN ?></span></div>
  <div class="kpi kpi-alert"><span class="kpi-label">يعيدون</span><span class="kpi-value"><?= count($decided) - $passN ?></span></div>
  <div class="kpi"><span class="kpi-label">نسبة النجاح</span><span class="kpi-value"><?= $decided ? num($passN / count($decided) * 100) . '%' : '—' ?></span></div>
</div>
<div class="panel p-0">
  <table class="table align-middle mb-0 table-cards">
    <thead><tr><th>الرتبة</th><th>التلميذ</th><?php foreach (Result::TERMS as $t => $tl): ?><th class="num">الفصل <?= e($tl) ?></th><?php endforeach; ?><th class="num">السنوي</th><th>القرار</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr class="<?= $r['decision'] === 'يعيد' ? 'row-weak' : '' ?>">
        <td class="num fw-bold"><?= $r['rank'] ?? '—' ?></td>
        <td data-label="التلميذ"><?= e($r['student']['full_name']) ?></td>
        <?php foreach (Result::TERMS as $t => $tl): ?><td data-label="الفصل <?= e($tl) ?>" class="num"><?php if (!empty($r['partial'][$t])): ?><span class="chip chip-warn chip-xs">ناقص</span><?php else: ?><?= isset($r['terms'][$t]) && $r['terms'][$t] !== null ? num($r['terms'][$t], 2) : '—' ?><?php endif; ?></td><?php endforeach; ?>
        <td data-label="السنوي" class="num fw-bold"><?= $r['avg'] === null ? '—' : num($r['avg'], 2) ?></td>
        <td data-label="القرار"><?php if ($r['decision']): ?><span class="chip <?= $r['decision'] === 'ينتقل' ? 'chip-good' : 'chip-bad' ?>"><?= e($r['decision']) ?></span><?php else: ?><span class="chip chip-muted"><?= e(Result::PENDING) ?></span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
</div>
<?php endif; ?>
