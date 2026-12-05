<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Lang;

use App\Core\DB;
use App\Core\Settings;

final class Result
{
    /** الفصول الدراسية: الرقم المخزن في القاعدة => الاسم المعروض */
    public const TERMS = [1 => 'term.1', 2 => 'term.2', 3 => 'term.3'];

    /** التقييمات: الفرضان والامتحان (الأساسي: امتحان فقط) */

    /** رقم فصل صالح من مدخل (1..3) أو null */
    public static function term($v): ?int
    {
        $t = is_numeric($v) ? (int) $v : 0;
        return isset(self::TERMS[$t]) ? $t : null;
    }

    /** يظهر مكان القرار قبل اكتمال معدلات الفصول الثلاثة */

    /**
     * كشف قسم كامل لفصل: لكل تلميذ تفاصيل كل مادة والمعدل والرتبة.
     * الأساسي: المادة = درجة واحدة من الدرجة القصوى؛ المعدل = المجموع ÷ مجموع القصوى × السلّم
     * الثانوي: المادة = (معدل الفرضين + الامتحان × الوزن) ÷ (1 + الوزن)؛ المعدل = Σ(مادة × ضارب) ÷ Σ ضوارب
     */
    public static function classSheet(array $class, int $term): array
    {
        $plan = Curriculum::planForClass($class);
        $primary = Curriculum::isPrimary($class['level_code'] ?? null);
        $scale = Curriculum::scale($class['level_code'] ?? null);
        $w = max(0.0, (float) Settings::get('comp_weight', 2));
        $students = Student::byClass((int) $class['id']);

        // الدرجات مرتبطة بالتسجيل السنوي: تلميذ نُقل من قسم لآخر أثناء السنة يحتفظ بدرجات فصوله السابقة
        $raw = [];
        $ids = array_map(static fn($st) => (int) $st['enrollment_id'], $students);
        foreach ($ids ? DB::all(
            'SELECT enrollment_id, subject_id, exam_type, score FROM results
             WHERE enrollment_id IN (' . DB::placeholders($ids) . ') AND term = ? AND school_id = ?',
            [...$ids, $term, sid()]
        ) : [] as $r) {
            $raw[(int) $r['enrollment_id']][(int) $r['subject_id']][$r['exam_type']] = (float) $r['score'];
        }

        $sumMax = 0.0;
        $sumCoef = 0.0;
        foreach ($plan as $s) {
            $sumMax += (float) $s['max_score'];
            $sumCoef += (float) $s['coefficient'];
        }

        $rows = [];
        foreach ($students as $st) {
            $sid = (int) $st['enrollment_id'];
            $detail = [];
            $total = 0.0;
            $wSum = 0.0;
            $cSum = 0.0;
            $missing = 0;
            foreach ($plan as $s) {
                $subId = (int) $s['id'];
                $e = $raw[$sid][$subId] ?? [];
                if ($primary) {
                    $score = $e[__('composition')] ?? ($e[__('examen')] ?? null);
                    $detail[$subId] = ['score' => $score, 'avg' => $score];
                    if ($score === null) {
                        $missing++;
                    } else {
                        $total += $score;
                    }
                    continue;
                }
                $devs = array_values(array_filter([$e[__('devoir_1')] ?? null, $e[__('devoir_2')] ?? null], static fn($v) => $v !== null));
                $dev = $devs ? array_sum($devs) / count($devs) : null;
                $comp = $e[__('composition')] ?? null;
                if ($dev !== null && $comp !== null) {
                    $avg = ($dev + $comp * $w) / (1 + $w);
                } else {
                    $avg = $comp ?? $dev;
                }
                $detail[$subId] = ['f1' => $e[__('devoir_1')] ?? null, 'f2' => $e[__('devoir_2')] ?? null, 'dev' => $dev, 'comp' => $comp,
                    'avg' => $avg === null ? null : round($avg, 2)];
                if ($avg === null) {
                    $missing++;
                } else {
                    $coef = (float) $s['coefficient'];
                    $wSum += $avg * $coef;
                    $cSum += $coef;
                    $total += $avg * $coef;
                }
            }
            if ($primary) {
                // لا حساب عام لدرجات ناقصة (حتى لا يُقارَن بمن اكتملت درجاته)
                $avg = ($sumMax > 0 && $missing === 0 && $plan) ? round($total / $sumMax * $scale, 2) : null;
            } else {
                $avg = $cSum > 0 ? round($wSum / $cSum, 2) : null;
            }
            // incomplete: له درجات لكن تنقصه مادة أو أكثر ⇒ «ناقص»: لا رتبة، ولا إحصاءات، ولا يدخل في المعدل السنوي.
            // من لا درجة له في الفصل أصلاً ليس «ناقصاً» بل فصله فارغ (يظهر —).
            $rows[] = ['student' => $st, 'detail' => $detail, 'total' => round($total, 2), 'missing' => $missing, 'avg' => $avg,
                'incomplete' => $missing > 0 && $missing < count($plan)];
        }
        self::rank($rows);
        return ['plan' => $plan, 'rows' => $rows, 'primary' => $primary, 'scale' => $scale, 'sumMax' => $sumMax,
            'sumCoef' => $sumCoef, 'weight' => $w, 'pass' => Curriculum::passMark($class['level_code'] ?? null)];
    }

    /** النتائج السنوية: معدل كل فصل + المعدل السنوي + الرتبة + القرار */
    public static function annual(array $class): array
    {
        $terms = [];
        foreach (array_keys(self::TERMS) as $t) {
            $terms[$t] = self::classSheet($class, $t);
        }
        $pass = Curriculum::passMark($class['level_code'] ?? null);
        $primary = Curriculum::isPrimary($class['level_code'] ?? null);
        $rows = [];
        // لا معدل سنوي ولا قرار ولا رتبة سنوية إلا باكتمال معدلات الفصول الثلاثة (كل المراحل)
        foreach (Student::byClass((int) $class['id']) as $st) {
            $sid = (int) $st['id'];
            $avgs = [];
            $partial = [];
            foreach ($terms as $t => $sheet) {
                foreach ($sheet['rows'] as $r) {
                    if ((int) $r['student']['id'] === $sid) {
                        $avgs[$t] = $r['avg'];
                        $partial[$t] = $r['incomplete'];
                    }
                }
            }
            $annual = self::annualAverage(self::completeOnly($avgs, $partial));
            $rows[] = ['student' => $st, 'terms' => $avgs, 'partial' => $partial, 'avg' => $annual, 'complete' => $annual !== null,
                'decision' => self::decision($annual, $pass)];
        }
        self::rank($rows);
        return ['rows' => $rows, 'pass' => $pass, 'scale' => Curriculum::scale($class['level_code'] ?? null), 'primary' => $primary];
    }

    /**
     * المعدل السنوي من معدلات الفصول [term => avg|null].
     * null ما لم تكتمل معدلات الفصول الثلاثة كلها: لا يُبنى قرار ولا ترحيل على بيانات ناقصة.
     */
    public static function annualAverage(array $termAvgs): ?float
    {
        $weights = self::termWeights();
        $sum = 0.0;
        $wSum = 0.0;
        foreach (array_keys(self::TERMS) as $t) {
            if (!isset($termAvgs[$t]) || $termAvgs[$t] === null) {
                return null;
            }
            $sum += (float) $termAvgs[$t] * $weights[$t];
            $wSum += $weights[$t];
        }
        return $wSum > 0 ? round($sum / $wSum, 2) : null;
    }

    /** أوزان الفصول في المعدل السنوي من إعدادات المدرسة [term => weight]؛ الافتراضي 1/1/1 (متوسط بسيط) */
    public static function termWeights(): array
    {
        $w = [];
        foreach (array_keys(self::TERMS) as $t) {
            $v = Settings::get('term_w' . $t, '1');
            $w[$t] = is_numeric($v) ? max(0.0, (float) $v) : 1.0;
        }
        return array_sum($w) > 0 ? $w : array_fill_keys(array_keys(self::TERMS), 1.0);
    }

    /** وصف قاعدة المعدل السنوي للعرض */
    public static function annualFormula(): string
    {
        $w = self::termWeights();
        if (count(array_unique($w)) === 1) {
            return __('moyenne_annuelle_moyenne_des_trois_trime');
        }
        $parts = [];
        foreach (array_values($w) as $i => $v) {
            $parts[] = __('t') . ($i + 1) . ($v == 1.0 ? '' : ' × ' . num($v, $v == (int) $v ? 0 : 1));
        }
        return __('moyenne_annuelle') . implode(' + ', $parts) . ') ÷ ' . num(array_sum($w), array_sum($w) == (int) array_sum($w) ? 0 : 1);
    }

    /** معدلات الفصول مع إسقاط الفصول الناقصة (تنقصها مادة): لا تُحتسب في المعدل السنوي */
    public static function completeOnly(array $termAvgs, array $partial): array
    {
        foreach ($partial as $t => $isPartial) {
            if ($isPartial) {
                $termAvgs[$t] = null;
            }
        }
        return $termAvgs;
    }

    /** إحصاءات القسم من المكتملين فقط: [معدلات المكتملين، عدد الناقصين] */
    public static function completeAverages(array $rows): array
    {
        $avgs = [];
        $incomplete = 0;
        foreach ($rows as $r) {
            if (!empty($r['incomplete'])) {
                $incomplete++;
            } elseif ($r['avg'] !== null) {
                $avgs[] = (float) $r['avg'];
            }
        }
        return [$avgs, $incomplete];
    }

    /** القرار: pass / repeat (يُخزَّن في التسجيل)، ويُعرض بـ decisionLabel() */
    public const DECISIONS = ['pass', 'repeat'];

    /** pass / repeat، أو null إن لم يكتمل المعدل السنوي */
    public static function decision(?float $annual, float $pass): ?string
    {
        return $annual === null ? null : ($annual >= $pass ? 'pass' : 'repeat');
    }

    /** ينتقل / يعيد (أو «لم يكتمل» إن لم يُتخذ قرار)، بلغة معيّنة اختيارياً */
    /** مفتاح القرار؛ $gender = female ⇒ «تنتقل / Admise» */
    public static function decisionKey(?string $code, ?string $gender = null): string
    {
        $f = $gender === 'female' ? '_f' : '';
        return match ($code) { 'pass' => 'decision.pass' . $f, 'repeat' => 'decision.repeat' . $f, default => 'decision.pending' };
    }

    public static function decisionLabel(?string $code, ?string $locale = null, ?string $gender = null): string
    {
        return Lang::get(self::decisionKey($code, $gender), [], $locale);
    }

    /** أسماء الفصول: الأول، الثاني، الثالث */
    public static function terms(?string $locale = null): array
    {
        $out = [];
        foreach (self::TERMS as $t => $k) {
            $out[$t] = Lang::get($k, [], $locale);
        }
        return $out;
    }

    /**
     * ترتيب تنافسي: المتساوون يأخذون نفس الرتبة.
     * لا يُرتَّب من نقصته درجات مواد (missing > 0) حتى لا يُقارَن معدل جزئي بمعدل كامل.
     */
    private static function rank(array &$rows): void
    {
        $rankable = static fn($r) => $r['avg'] !== null && (int) ($r['missing'] ?? 0) === 0 && empty($r['incomplete']);
        $avgs = [];
        foreach ($rows as $r) {
            if ($rankable($r)) {
                $avgs[] = (float) $r['avg'];
            }
        }
        rsort($avgs);
        foreach ($rows as &$r) {
            $r['rank'] = $rankable($r) ? array_search((float) $r['avg'], $avgs, true) + 1 : null;
        }
        unset($r);
    }

    /**
     * التقدير. الأساسي بنسبة المجموع: ممتاز ≥90%، جيد جداً ≥80%، جيد ≥70%، مقبول ≥50%، وإلا ضعيف.
     * الإعدادي والثانوي بالمعدل من 20.
     */
    /**
     * مفتاح التقدير (appr.*)، بسلّم واحد للعربية والفرنسية حتى يتطابق الكشف الثنائي:
     * الإعدادي والثانوي (على 20): 18 ممتاز/Excellent، 16 جيد جداً/Très bien، 14 جيد/Bien، 12 مستحسن/Assez bien،
     * 10 مقبول/Passable، 8 ضعيف/Insuffisant، وما دونها ضعيف جداً/Très insuffisant.
     * الأساسي (نسبة من الدرجة القصوى): 90، 80، 70، 60، 50، ثم ضعيف.
     */
    public static function appreciationKey(?float $avg, float $scale, bool $primary = false): ?string
    {
        if ($avg === null || $scale <= 0) {
            return null;
        }
        if ($primary) {
            $p = $avg / $scale * 100;
            return match (true) {
                $p >= 90 => 'appr.excellent',
                $p >= 80 => 'appr.tres_bien',
                $p >= 70 => 'appr.bien',
                $p >= 60 => 'appr.assez_bien',
                $p >= 50 => 'appr.passable',
                default => 'appr.insuffisant',
            };
        }
        $p = $avg / $scale * 20;
        return match (true) {
            $p >= 18 => 'appr.excellent',
            $p >= 16 => 'appr.tres_bien',
            $p >= 14 => 'appr.bien',
            $p >= 12 => 'appr.assez_bien',
            $p >= 10 => 'appr.passable',
            $p >= 8 => 'appr.insuffisant',
            default => 'appr.tres_insuffisant',
        };
    }

    public static function appreciation(?float $avg, float $scale, bool $primary = false, ?string $locale = null): string
    {
        $k = self::appreciationKey($avg, $scale, $primary);
        return $k === null ? '' : Lang::get($k, [], $locale);
    }
}
