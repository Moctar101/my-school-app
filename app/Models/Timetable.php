<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Settings;

/**
 * جدول الحصص للسنة الحالية.
 *  - الخانة = (يوم، رقم حصة). الأيام من الإعداد tt_days (1 = الاثنين … 7 = الأحد)، والحصص وأوقاتها من tt_periods.
 *  - «الدروس» = مواد خطة كل قسم بساعاتها الأسبوعية (tt_hours، وإلا قيمة تقديرية) وأستاذها من الإسنادات.
 *  - الحصص الموزعة في tt_entries (pinned = مثبتة لا يغيّرها المولّد).
 * التوزيع الآلي يجري في المتصفح (assets/js/timetable.js)، والخادم يتحقق فقط ويحفظ.
 */
final class Timetable
{
    /** أوقات افتراضية: 6 حصص صباحية مع استراحة بعد الثالثة */
    public const DEFAULT_PERIODS = [
        [1, '08:00', '09:00'], [2, '09:00', '10:00'], [3, '10:00', '11:00'],
        [4, '11:15', '12:15'], [5, '12:15', '13:15'], [6, '13:15', '14:15'],
    ];
    public const MAX_PERIODS = 8;   // يطابق رموز غياب الحصة s1..s8

    /** @return int[] أيام الدراسة (ISO) */
    public static function days(): array
    {
        $d = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) Settings::get('tt_days', '1,2,3,4,5'))),
            static fn($x) => $x >= 1 && $x <= 7)));
        sort($d);
        return $d ?: [1, 2, 3, 4, 5];
    }

    /** اسم اليوم بلغة الواجهة */
    public static function dayName(int $day, bool $short = false): string
    {
        return __(($short ? 'tt.dshort.' : 'tt.day.') . $day);
    }

    /** الحصص [num => [num, start, end]]؛ تُنشأ الافتراضية عند أول استعمال */
    public static function periods(): array
    {
        $rows = DB::all('SELECT num, start_time, end_time FROM tt_periods WHERE school_id = ? ORDER BY num', [sid()]);
        if (!$rows) {
            foreach (self::DEFAULT_PERIODS as [$n, $s, $e]) {
                DB::run('INSERT IGNORE INTO tt_periods (school_id, num, start_time, end_time) VALUES (?, ?, ?, ?)', [sid(), $n, $s, $e]);
            }
            $rows = DB::all('SELECT num, start_time, end_time FROM tt_periods WHERE school_id = ? ORDER BY num', [sid()]);
        }
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['num']] = ['num' => (int) $r['num'], 'start' => substr((string) $r['start_time'], 0, 5), 'end' => substr((string) $r['end_time'], 0, 5)];
        }
        return $out;
    }

    /** ساعات تقديرية: الإعدادي والثانوي = الضارب، والأساسي = الدرجة القصوى ÷ 10 (العربية 80 ⇒ 8 حصص) */
    public static function defaultHours(array $class, array $planRow): int
    {
        $h = Curriculum::isPrimary($class['level_code'] ?? null)
            ? (float) $planRow['max_score'] / 10
            : (float) $planRow['coefficient'];
        return max(1, min(12, (int) round($h)));
    }

    /** أقسام السنة الحالية */
    public static function classes(): array
    {
        return ClassRoom::forYear();
    }

    /**
     * دروس قسم: [subject_id => [subject_id, name, name_ar, name_fr, hours, default_hours, teacher_id, teacher]]
     */
    public static function lessons(array $class): array
    {
        $hours = [];
        foreach (DB::all('SELECT subject_id, hours FROM tt_hours WHERE school_id = ? AND class_id = ?', [sid(), (int) $class['id']]) as $r) {
            $hours[(int) $r['subject_id']] = (int) $r['hours'];
        }
        $teachers = [];
        foreach (DB::all(
            'SELECT ta.subject_id, e.id, e.full_name FROM teacher_assignments ta JOIN employees e ON e.id = ta.employee_id AND e.archived_at IS NULL
             WHERE ta.school_id = ? AND ta.class_id = ?', [sid(), (int) $class['id']]
        ) as $r) {
            $teachers[(int) $r['subject_id']] = ['id' => (int) $r['id'], 'name' => (string) $r['full_name']];
        }
        $out = [];
        foreach (Curriculum::planForClass($class) as $s) {
            $sid = (int) $s['id'];
            $def = self::defaultHours($class, $s);
            $out[$sid] = [
                'subject_id' => $sid, 'name' => subject_name($s), 'name_ar' => $s['name_ar'], 'name_fr' => $s['name_fr'] ?? null,
                'hours' => $hours[$sid] ?? $def, 'default_hours' => $def, 'custom' => isset($hours[$sid]),
                'teacher_id' => $teachers[$sid]['id'] ?? null, 'teacher' => $teachers[$sid]['name'] ?? null,
            ];
        }
        return $out;
    }

    /** حصص السنة الحالية: كل الأقسام، أو قسم واحد، أو أستاذ واحد */
    public static function entries(?int $classId = null, ?int $employeeId = null): array
    {
        $sql = 'SELECT t.class_id, t.day, t.num, t.subject_id, t.employee_id, t.pinned, c.name AS class_name,
                       ' . subject_sql('s') . ' AS subject_name, e.full_name AS teacher
                FROM tt_entries t JOIN classes c ON c.id = t.class_id JOIN subjects s ON s.id = t.subject_id
                LEFT JOIN employees e ON e.id = t.employee_id
                WHERE t.school_id = ? AND c.school_year_id = ?';
        $p = [sid(), SchoolYear::currentId()];
        if ($classId) {
            $sql .= ' AND t.class_id = ?';
            $p[] = $classId;
        }
        if ($employeeId) {
            $sql .= ' AND t.employee_id = ?';
            $p[] = $employeeId;
        }
        return array_map(static fn($r) => [
            'class_id' => (int) $r['class_id'], 'day' => (int) $r['day'], 'num' => (int) $r['num'], 'subject_id' => (int) $r['subject_id'],
            'teacher_id' => $r['employee_id'] === null ? null : (int) $r['employee_id'], 'pinned' => (int) $r['pinned'] === 1,
            'class_name' => $r['class_name'], 'subject' => $r['subject_name'], 'teacher' => $r['teacher'],
        ], DB::all($sql . ' ORDER BY t.day, t.num', $p));
    }

    /** أوقات عدم التفرغ: [employee_id => ['day-num', ...]] */
    public static function unavailable(?int $employeeId = null): array
    {
        $out = [];
        $rows = $employeeId
            ? DB::all('SELECT employee_id, day, num FROM tt_unavailable WHERE school_id = ? AND employee_id = ?', [sid(), $employeeId])
            : DB::all('SELECT employee_id, day, num FROM tt_unavailable WHERE school_id = ?', [sid()]);
        foreach ($rows as $r) {
            $out[(int) $r['employee_id']][] = $r['day'] . '-' . $r['num'];
        }
        return $out;
    }

    /** الأساتذة: الموظفون العاملون بوظيفة أستاذ أو لهم إسناد */
    public static function teachers(): array
    {
        return DB::all(
            "SELECT DISTINCT e.id, e.full_name FROM employees e
             LEFT JOIN teacher_assignments ta ON ta.employee_id = e.id
             WHERE e.school_id = ? AND e.archived_at IS NULL AND (e.role = 'teacher' OR ta.id IS NOT NULL)
             ORDER BY e.full_name", [sid()]
        );
    }

    /** كل ما يحتاجه المحرر والمولّد في المتصفح (JSON) */
    public static function payload(): array
    {
        $classes = [];
        $lessons = [];
        foreach (self::classes() as $c) {
            $classes[] = ['id' => (int) $c['id'], 'name' => (string) $c['name'], 'primary' => Curriculum::isPrimary($c['level_code'])];
            foreach (self::lessons($c) as $l) {
                if ($l['hours'] > 0) {
                    $lessons[] = ['class_id' => (int) $c['id'], 'subject_id' => $l['subject_id'], 'subject' => $l['name'],
                        'hours' => $l['hours'], 'teacher_id' => $l['teacher_id']];
                }
            }
        }
        $teachers = [];
        foreach (self::teachers() as $t) {
            $teachers[(string) $t['id']] = (string) $t['full_name'];
        }
        $days = [];
        foreach (self::days() as $d) {
            $days[] = ['day' => $d, 'name' => self::dayName($d), 'short' => self::dayName($d, true)];
        }
        return [
            'days' => $days, 'periods' => array_values(self::periods()), 'classes' => $classes, 'lessons' => $lessons,
            'teachers' => (object) $teachers, 'unavailable' => (object) self::unavailable(),
            'entries' => array_map(static fn($e) => array_intersect_key($e, array_flip(['class_id', 'day', 'num', 'subject_id', 'teacher_id', 'pinned'])), self::entries()),
        ];
    }

    /**
     * يتحقق من حصص مقترحة ويعيد قائمة الأخطاء (فارغة = صالحة).
     * $proposed: [['class_id','day','num','subject_id','pinned'], ...] تحل محل حصص أقسامها ($classIds).
     * الأستاذ يُؤخذ من الإسناد الحالي (لا من الطلب).
     */
    public static function validate(array $proposed, array $classIds, ?array &$clean = null): array
    {
        $errors = [];
        $days = array_flip(self::days());
        $periods = self::periods();
        $classes = [];
        foreach (self::classes() as $c) {
            $classes[(int) $c['id']] = $c;
        }
        $lessons = [];
        foreach ($classIds as $cid) {
            if (!isset($classes[$cid])) {
                $errors[] = __('tt.err.class');
                return $errors;
            }
            $lessons[$cid] = self::lessons($classes[$cid]);
        }
        $unav = self::unavailable();
        // حصص الأقسام الأخرى (تبقى كما هي) لكشف تعارض الأستاذ
        $busy = [];
        foreach (self::entries() as $e) {
            if (!in_array($e['class_id'], $classIds, true) && $e['teacher_id']) {
                $busy[$e['teacher_id'] . ':' . $e['day'] . '-' . $e['num']] = $e['class_name'];
            }
        }
        $clean = [];
        $slotUsed = [];
        $count = [];
        foreach ($proposed as $p) {
            $cid = (int) ($p['class_id'] ?? 0);
            $day = (int) ($p['day'] ?? 0);
            $num = (int) ($p['num'] ?? 0);
            $sub = (int) ($p['subject_id'] ?? 0);
            if (!in_array($cid, $classIds, true) || !isset($days[$day]) || !isset($periods[$num]) || !isset($lessons[$cid][$sub])) {
                $errors[] = __('tt.err.invalid');
                continue;
            }
            $cname = (string) $classes[$cid]['name'];
            $slot = $day . '-' . $num;
            $where = self::dayName($day) . ' — ' . __('tt.period_n', ['n' => $num]);
            if (isset($slotUsed[$cid . ':' . $slot])) {
                $errors[] = __('tt.err.class_twice', ['class' => $cname, 'slot' => $where]);
                continue;
            }
            $slotUsed[$cid . ':' . $slot] = true;
            $l = $lessons[$cid][$sub];
            $tid = $l['teacher_id'];
            if ($tid) {
                $key = $tid . ':' . $slot;
                if (isset($busy[$key])) {
                    $errors[] = __('tt.err.teacher_busy', ['teacher' => $l['teacher'], 'slot' => $where, 'class' => $busy[$key]]);
                }
                $busy[$key] = $cname;
                if (in_array($slot, $unav[$tid] ?? [], true)) {
                    $errors[] = __('tt.err.unavailable', ['teacher' => $l['teacher'], 'slot' => $where]);
                }
            }
            $count[$cid . ':' . $sub] = ($count[$cid . ':' . $sub] ?? 0) + 1;
            if ($count[$cid . ':' . $sub] > $l['hours']) {
                $errors[] = __('tt.err.hours', ['subject' => $l['name'], 'class' => $cname, 'n' => $l['hours']]);
            }
            $clean[] = ['class_id' => $cid, 'day' => $day, 'num' => $num, 'subject_id' => $sub, 'employee_id' => $tid, 'pinned' => !empty($p['pinned']) ? 1 : 0];
        }
        return array_values(array_unique($errors));
    }

    /** يستبدل حصص الأقسام المذكورة بالحصص المعطاة (بعد validate) */
    public static function replace(array $classIds, array $clean): void
    {
        DB::transaction(static function () use ($classIds, $clean) {
            if ($classIds) {
                DB::run('DELETE FROM tt_entries WHERE school_id = ? AND class_id IN (' . DB::placeholders($classIds) . ')', [sid(), ...$classIds]);
            }
            foreach ($clean as $c) {
                DB::insert('tt_entries', ['school_id' => sid()] + $c);
            }
        });
    }

    /** الحصة الجارية (أو آخر حصة بدأت اليوم) لأستاذ: [class_id, subject_id, num, start] أو null */
    public static function currentFor(int $employeeId, ?int $dayOverride = null, ?string $timeOverride = null): ?array
    {
        $day = $dayOverride ?? (int) date('N');
        $now = $timeOverride ?? date('H:i');
        $best = null;
        $periods = self::periods();
        foreach (self::entries(null, $employeeId) as $e) {
            $p = $periods[$e['num']] ?? null;
            if ($e['day'] !== $day || !$p || $p['start'] > $now) {
                continue;
            }
            // الحصة الجارية أولاً، وإلا آخر حصة انتهت اليوم (تسجيل متأخر قليلاً)
            if ($best === null || $p['start'] > $best['start']) {
                $best = ['class_id' => $e['class_id'], 'subject_id' => $e['subject_id'], 'num' => $e['num'], 'start' => $p['start'], 'end' => $p['end']];
            }
        }
        return $best;
    }
}
