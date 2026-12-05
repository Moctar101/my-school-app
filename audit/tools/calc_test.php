<?php
/**
 * اختبار صحة الحسابات: يعيد حساب المعدلات والرتب من القاعدة مباشرة (منطق مستقل)
 * ويقارنها بمخرجات App\Models\Result. لا يعدّل الكود ولا البيانات.
 *   php audit/tools/calc_test.php
 */
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__, 2));
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_HOST'] = 'cli';
ob_start();
require BASE_PATH . '/app/bootstrap.php';
ob_end_clean();
use App\Core\{Auth, DB, Settings};
use App\Models\{Result, Curriculum};

function asSchool(int $schoolId): void {
    $uid = (int) DB::value('SELECT id FROM users WHERE school_id = ? AND role_id = 1 LIMIT 1', [$schoolId]);
    $r = new ReflectionClass(Auth::class);
    $r->setStaticPropertyValue('loaded', true);
    $r->setStaticPropertyValue('user', ['id' => $uid, 'username' => 'x', 'full_name' => 'x', 'role_id' => 1, 'school_id' => $schoolId, 'is_active' => 1, 'is_tester' => 0]);
    $s = new ReflectionClass(Settings::class);
    foreach ($s->getStaticProperties() as $k => $v) { $s->setStaticPropertyValue($k, is_array($v) ? [] : $v); }
}
$fail = 0; $ok = 0; $notes = [];
$check = function (bool $c, string $msg) use (&$fail, &$ok) { $c ? $ok++ : ($fail++ || true) && print("FAIL: $msg\n"); };

foreach ([1, 2] as $school) {
    asSchool($school);
    $w = (float) Settings::get('comp_weight', 2);
    foreach (DB::all('SELECT * FROM classes WHERE school_id = ? AND id IN (SELECT DISTINCT class_id FROM students) ORDER BY id', [$school]) as $class) {
        $sheet = Result::classSheet($class, 'الأول');
        $plan = $sheet['plan'];
        $primary = Curriculum::isPrimary($class['level_code']);
        // --- إعادة حساب مستقلة ---
        $expected = [];
        foreach (DB::all('SELECT id FROM students WHERE class_id = ? AND school_id = ?', [$class['id'], $school]) as $st) {
            $num = 0; $den = 0; $missing = 0;
            foreach ($plan as $p) {
                $sc = [];
                foreach (DB::all("SELECT exam_type, score FROM Results WHERE student_id=? AND subject_id=? AND term='الأول' AND school_id=?", [$st['id'], $p['id'], $school]) as $r) { $sc[$r['exam_type']] = (float) $r['score']; }
                if ($primary) {
                    if (!isset($sc['امتحان'])) { $missing++; continue; }
                    $num += $sc['امتحان']; $den += (float) $p['max_score'];
                } else {
                    $f = array_values(array_filter([$sc['فرض1'] ?? null, $sc['فرض2'] ?? null], fn($v) => $v !== null));
                    if (!$f && !isset($sc['امتحان'])) { $missing++; continue; }
                    $dev = $f ? array_sum($f) / count($f) : null;
                    $m = ($dev !== null && isset($sc['امتحان'])) ? ($dev + $sc['امتحان'] * $w) / (1 + $w) : ($sc['امتحان'] ?? $dev);
                    $num += $m * (float) $p['coefficient']; $den += (float) $p['coefficient'];
                }
            }
            $avg = $primary ? ($missing ? null : round($num / $den * $sheet['scale'], 2)) : round($num / $den, 2);
            $expected[(int) $st['id']] = ['avg' => $avg, 'missing' => $missing];
        }
        $vals = array_column(array_filter($expected, fn($e) => $e['avg'] !== null && !$e['missing']), 'avg');
        foreach ($sheet['rows'] as $row) {
            $id = (int) $row['student']['id'];
            $e = $expected[$id];
            $check(abs((float) $row['avg'] - (float) $e['avg']) < 0.006 && ($row['avg'] === null) === ($e['avg'] === null), "school $school class {$class['name']} student $id avg {$row['avg']} vs {$e['avg']}");
            $er = ($e['avg'] !== null && !$e['missing']) ? 1 + count(array_filter($vals, fn($v) => $v > $e['avg'])) : null;
            $check($row['rank'] === $er, "rank student $id {$row['rank']} vs $er");
        }
        // حالات حدّية مزروعة: i=0 و i=1 متساويان، i=24 تنقصه مادة
        $ids = array_map(fn($r) => (int) $r['student']['id'], $sheet['rows']);
        sort($ids);
        $byId = array_column(array_map(fn($r) => ['id' => (int) $r['student']['id']] + $r, $sheet['rows']), null, 'id');
        $tie = $byId[$ids[0]]['rank'] === $byId[$ids[1]]['rank'];
        $miss = $byId[$ids[24]];
        $notes[] = sprintf('%-6s %-10s coef=%-5s sumMax=%-5s tie(rank %s=%s)=%s | missing pupil: avg=%s rank=%s',
            $school, $class['level_code'], $sheet['sumCoef'], $sheet['sumMax'], $byId[$ids[0]]['rank'], $byId[$ids[1]]['rank'], $tie ? 'OK' : 'NO',
            var_export($miss['avg'], true), var_export($miss['rank'], true));
        // النتائج السنوية مع فصل واحد فقط مدخل
        $an = Result::annual($class);
        $dec = array_count_values(array_map(fn($r) => (string) $r['decision'], $an['rows']));
        $ranked = count(array_filter($an['rows'], fn($r) => $r['rank'] !== null));
        $missAnnual = array_values(array_filter($an['rows'], fn($r) => (int) $r['student']['id'] === $ids[24]))[0];
        $notes[] = sprintf('       annual (only term1 entered): decisions=%s ranked=%d | missing pupil annual=%s rank=%s',
            json_encode($dec, JSON_UNESCAPED_UNICODE), $ranked, var_export($missAnnual['avg'], true), var_export($missAnnual['rank'], true));
    }
}
echo implode("\n", $notes), "\n\nchecks ok=$ok fail=$fail\n";
