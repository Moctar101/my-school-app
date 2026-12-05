<?php
/**
 * اختبار صحة الحسابات (يُشغَّل بعد tests/fixtures/seed.php و seed_terms.php — tests/run.sh يفعل ذلك):
 *   php tests/calc.php
 *
 * يعيد حساب المعدلات والرتب من القاعدة مباشرة بمنطق مستقل ويقارنها بـ App\Models\Result.
 * تلاميذ البذرة يُعرفون برقمهم المدرسي (≥ 5000) وترتيبهم في القسم، لا بموضعهم بين كل تلاميذ القسم
 * (قسما 1AF و1AC في المدرسة 1 فيهما أيضاً تلاميذ tests/smoke.php).
 *   البذرة: i=0 و i=1 متطابقان تماماً · i=24 تنقصه المادة الأولى في الفصل الأول
 *   seed_terms: المدرسة 2 لها 3 فصول، وآخر تلميذ في كل قسم بلا الفصل الثالث · المدرسة 1 فصل واحد فقط
 */
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'cli';
ob_start();
require BASE_PATH . '/app/bootstrap.php';
ob_end_clean();

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use App\Models\Curriculum;
use App\Models\Result;

function asSchool(int $schoolId): void
{
    $uid = (int) DB::value('SELECT id FROM users WHERE school_id = ? AND role_id = 1 ORDER BY id LIMIT 1', [$schoolId]);
    $r = new ReflectionClass(Auth::class);
    $r->setStaticPropertyValue('loaded', true);
    $r->setStaticPropertyValue('user', ['id' => $uid, 'username' => 'x', 'full_name' => 'x', 'role_id' => 1,
        'school_id' => $schoolId, 'is_active' => 1, 'is_tester' => 0]);
    (new ReflectionClass(Settings::class))->setStaticPropertyValue('cache', []);
}

$ok = 0;
$fail = 0;
function check(bool $c, string $msg): void
{
    global $ok, $fail;
    if ($c) {
        $ok++;
    } else {
        $fail++;
        echo "FAIL: $msg\n";
    }
}

/** إعادة حساب مستقلة لمعدل تلميذ في فصل: [avg|null, missing] */
function expected(int $enrId, array $plan, bool $primary, float $scale, float $w, int $term, int $school): array
{
    $num = 0.0;
    $den = 0.0;
    $missing = 0;
    $sumMax = array_sum(array_map(static fn($p) => (float) $p['max_score'], $plan));
    foreach ($plan as $p) {
        $sc = [];
        foreach (DB::all('SELECT exam_type, score FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = ? AND school_id = ?',
            [$enrId, $p['id'], $term, $school]) as $r) {
            $sc[$r['exam_type']] = (float) $r['score'];
        }
        if ($primary) {
            if (!isset($sc['امتحان'])) {
                $missing++;
                continue;
            }
            $num += $sc['امتحان'];
            continue;
        }
        $f = array_values(array_filter([$sc['فرض1'] ?? null, $sc['فرض2'] ?? null], static fn($v) => $v !== null));
        if (!$f && !isset($sc['امتحان'])) {
            $missing++;
            continue;
        }
        $dev = $f ? array_sum($f) / count($f) : null;
        $m = ($dev !== null && isset($sc['امتحان'])) ? ($dev + $sc['امتحان'] * $w) / (1 + $w) : ($sc['امتحان'] ?? $dev);
        $num += $m * (float) $p['coefficient'];
        $den += (float) $p['coefficient'];
    }
    if ($primary) {
        return [$missing ? null : round($num / $sumMax * $scale, 2), $missing];
    }
    return [$den > 0 ? round($num / $den, 2) : null, $missing];
}

/** رتبة تنافسية مستقلة: 1 + عدد من معدله أعلى، بين المكتملين فقط */
function rankOf(?float $avg, array $pool): ?int
{
    return $avg === null ? null : 1 + count(array_filter($pool, static fn($v) => $v > $avg));
}

$classesTested = 0;
foreach ([1, 2] as $school) {
    asSchool($school);
    $w = (float) Settings::get('comp_weight', 2);
    // أوزان الفصول تُقرأ من جدول settings مباشرة (لا من Result) حتى يبقى الحساب مستقلاً
    $weights = [];
    foreach (array_keys(Result::TERMS) as $t) {
        $v = DB::value('SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = ?', [$school, 'term_w' . $t]);
        $weights[$t] = $v === null || $v === '' ? 1.0 : (float) $v;
    }
    foreach (DB::all('SELECT * FROM classes WHERE school_id = ? AND id IN (SELECT e.class_id FROM enrollments e JOIN students s ON s.id = e.student_id WHERE s.school_number >= 5000) ORDER BY id', [$school]) as $class) {
        $classesTested++;
        $primary = Curriculum::isPrimary($class['level_code']);
        $label = "مدرسة $school {$class['level_code']}";
        $seeded = array_map('intval', array_column(DB::all('SELECT s.id FROM students s JOIN enrollments e ON e.student_id = s.id WHERE e.class_id = ? AND s.school_number >= 5000 ORDER BY s.school_number', [$class['id']]), 'id'));
        $termExp = [];

        foreach (array_keys(Result::TERMS) as $term) {
            $sheet = Result::classSheet($class, $term);
            $exp = [];
            foreach ($sheet['rows'] as $row) {
                $exp[(int) $row['student']['id']] = expected((int) $row['student']['enrollment_id'], $sheet['plan'], $primary, $sheet['scale'], $w, $term, $school);
            }
            $pool = array_map(static fn($e) => $e[0], array_filter($exp, static fn($e) => $e[0] !== null && $e[1] === 0));
            foreach ($sheet['rows'] as $row) {
                $id = (int) $row['student']['id'];
                [$ea, $em] = $exp[$id];
                check(($row['avg'] === null) === ($ea === null) && abs((float) $row['avg'] - (float) $ea) < 0.006, "$label ف$term تلميذ $id معدل {$row['avg']} ≠ $ea");
                check($row['missing'] === $em, "$label ف$term تلميذ $id ناقص {$row['missing']} ≠ $em");
                check($row['rank'] === ($em === 0 ? rankOf($ea, $pool) : null), "$label ف$term تلميذ $id رتبة " . var_export($row['rank'], true));
                if (array_key_exists('incomplete', $row)) {
                    check($row['incomplete'] === ($em > 0 && $em < count($sheet['plan'])), "$label ف$term تلميذ $id علامة ناقص");
                }
                $termExp[$id][$term] = ['avg' => $ea, 'missing' => $em];
            }
            if ($term === 1) {
                $byId = array_column(array_map(static fn($r) => ['id' => (int) $r['student']['id']] + $r, $sheet['rows']), null, 'id');
                // الحالات الحدّية المزروعة
                check($byId[$seeded[0]]['rank'] !== null && $byId[$seeded[0]]['rank'] === $byId[$seeded[1]]['rank'], "$label: المتساويان i=0 و i=1 لهما نفس الرتبة");
                check($byId[$seeded[24]]['missing'] > 0 && $byId[$seeded[24]]['rank'] === null, "$label: الناقص مادةً (i=24) بلا رتبة فصل");
            }
        }

        // النتائج السنوية: لا معدل ولا قرار ولا رتبة إلا باكتمال الفصول الثلاثة دون مواد ناقصة
        $an = Result::annual($class);
        $annualExp = [];
        foreach ($termExp as $id => $terms) {
            $complete = true;
            $sum = 0.0;
            $wsum = 0.0;
            foreach (array_keys(Result::TERMS) as $t) {
                $e = $terms[$t];
                if ($e['avg'] === null || ($e['missing'] > 0 && !getenv('CALC_ALLOW_PARTIAL_TERM'))) {
                    $complete = false;
                    break;
                }
                $sum += $e['avg'] * $weights[$t];
                $wsum += $weights[$t];
            }
            $annualExp[$id] = $complete && $wsum > 0 ? round($sum / $wsum, 2) : null;
        }
        $pool = array_filter($annualExp, static fn($v) => $v !== null);
        $decided = 0;
        foreach ($an['rows'] as $row) {
            $id = (int) $row['student']['id'];
            $ea = $annualExp[$id];
            check(($row['avg'] === null) === ($ea === null) && abs((float) $row['avg'] - (float) $ea) < 0.006, "$label سنوي تلميذ $id {$row['avg']} ≠ " . var_export($ea, true));
            check($row['decision'] === ($ea === null ? null : ($ea >= $an['pass'] ? 'pass' : 'repeat')), "$label قرار تلميذ $id");
            check($row['rank'] === rankOf($ea, $pool), "$label رتبة سنوية تلميذ $id");
            $decided += ($row['decision'] !== null && in_array($id, $seeded, true)) ? 1 : 0;
        }
        if ($school === 1) {
            check($decided === 0, "$label: فصل واحد فقط ⇒ لا قرار لأي تلميذ من البذرة (وُجد $decided)");
        } else {
            check($annualExp[end($seeded)] === null, "$label: آخر تلميذ بلا الفصل الثالث ⇒ لم يكتمل");
            if (!getenv('CALC_ALLOW_PARTIAL_TERM') || $primary) {
                check($annualExp[$seeded[24]] === null, "$label: الناقص مادةً في الفصل الأول ⇒ لا معدل سنوي");
            }
            check($decided > 0, "$label: قرارات للمكتملين");
        }
    }
}
check($classesTested === 6, "6 أقسام مختبرة (وُجد $classesTested)");
echo "calc: ok=$ok fail=$fail\n";
exit($fail ? 1 : 0);
