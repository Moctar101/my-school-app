<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Paginator;
use App\Core\Settings;

/**
 * التلميذ (بياناته الثابتة) + تسجيله السنوي (enrollments: القسم والرسوم والقرار لكل سنة).
 * التلميذ لا يُحذف بل يُؤرشف؛ والحذف النهائي ممكن فقط بعد مدة الأرشفة وإن لم تكن له دفعات.
 */
final class Student
{
    /** أعمدة جدول students التي يحررها النموذج */
    public const FIELDS = ['full_name', 'gender', 'birth_date', 'national_id', 'school_number',
        'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian2_name', 'guardian2_relation', 'guardian2_phone', 'primary_guardian'];

    public const RELATIONS = ['father' => 'relation.father', 'mother' => 'relation.mother', 'brother' => 'relation.brother', 'uncle' => 'relation.uncle', 'other' => 'relation.other'];

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function relations(): array
    {
        return array_map(static fn($k) => __($k), self::RELATIONS);
    }

    /** ولي الأمر الأساسي (لواتساب والوصولات): wa_name و wa_phone، مع إبقاء أعمدة الولي الأول */
    public const WA_COLS = "s.guardian_name, s.guardian_phone,
        CASE WHEN s.primary_guardian = 2 AND COALESCE(s.guardian2_phone, '') <> '' THEN s.guardian2_name ELSE s.guardian_name END AS wa_name,
        CASE WHEN s.primary_guardian = 2 AND COALESCE(s.guardian2_phone, '') <> '' THEN s.guardian2_phone ELSE s.guardian_phone END AS wa_phone";

    /** أعمدة التسجيل والقسم المضافة إلى سطر التلميذ */
    private const ENR_COLS = 'e.id AS enrollment_id, e.class_id, e.school_year_id, e.monthly_fee, e.fee_note, e.decision, e.annual_avg,
        c.name AS class_name, c.level_code, c.series, c.monthly_fee AS class_fee';

    /**
     * تسجيل التلميذ «المرجعي»: في السنة الحالية إن وُجد، وإلا أحدث تسجيل له.
     * (لملف التلميذ والمؤرشفين الذين لا تسجيل لهم في السنة الحالية)
     */
    private static function latestJoin(): string
    {
        $cur = SchoolYear::currentId();
        return "LEFT JOIN enrollments e ON e.id = (SELECT e2.id FROM enrollments e2 JOIN school_years y2 ON y2.id = e2.school_year_id
                    WHERE e2.student_id = s.id ORDER BY (e2.school_year_id = $cur) DESC, y2.start_year DESC, e2.id DESC LIMIT 1)
                LEFT JOIN classes c ON c.id = e.class_id";
    }

    /** بناء شروط البحث. الحالة: active (المسجلون في السنة) أو archived (المؤرشفون) */
    private static function where(array $f): array
    {
        $w = ['s.school_id = ?'];
        $p = [sid()];
        $archived = ($f['status'] ?? 'active') === 'archived';
        $w[] = $archived ? 's.archived_at IS NOT NULL' : ACTIVE_STUDENT;
        if (!empty($f['class_id'])) {
            $w[] = 'e.class_id = ?';
            $p[] = (int) $f['class_id'];
        }
        if (!empty($f['gender'])) {
            $w[] = 's.gender = ?';
            $p[] = $f['gender'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = DB::like((string) $f['q']);
            $w[] = "(s.full_name LIKE ? ESCAPE '!' OR s.national_id LIKE ? ESCAPE '!' OR CAST(s.school_number AS CHAR) LIKE ? ESCAPE '!'
                     OR s.guardian_phone LIKE ? ESCAPE '!' OR s.guardian2_phone LIKE ? ESCAPE '!')";
            array_push($p, $like, $like, $like, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    private static function from(array $f): string
    {
        // المسجلون: تسجيلهم في السنة المختارة (الحالية افتراضياً). المؤرشفون: آخر تسجيل لهم أياً كانت سنته.
        return ($f['status'] ?? 'active') === 'archived'
            ? 'FROM students s ' . self::latestJoin()
            : 'FROM students s ' . enr_join(isset($f['year_id']) ? (int) $f['year_id'] : null);
    }

    public static function count(array $f): int
    {
        [$w, $p] = self::where($f);
        return (int) DB::value('SELECT COUNT(*) ' . self::from($f) . " WHERE $w", $p);
    }

    public static function search(array $f, ?Paginator $pg = null): array
    {
        [$w, $p] = self::where($f);
        $order = ($f['status'] ?? 'active') === 'archived' ? 's.archived_at DESC' : 'c.id, s.full_name';
        $sql = 'SELECT s.*, ' . self::ENR_COLS . ' ' . self::from($f) . " WHERE $w ORDER BY $order";
        if ($pg) {
            $sql .= ' LIMIT ? OFFSET ?';
            $p[] = $pg->perPage;
            $p[] = $pg->offset();
        }
        return DB::all($sql, $p);
    }

    /** التلميذ مع تسجيله المرجعي (enrollment_id = null إن لم يُسجَّل في أي سنة) */
    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT s.*, ' . self::ENR_COLS . ', y.name AS year_name FROM students s ' . self::latestJoin() . '
             LEFT JOIN school_years y ON y.id = e.school_year_id WHERE s.id = ? AND s.school_id = ?',
            [$id, sid()]
        );
    }

    /** تسجيل التلميذ في سنة معينة (null إن لم يُسجَّل فيها) */
    public static function enrollment(int $studentId, ?int $yearId = null): ?array
    {
        return DB::one(
            'SELECT e.*, c.name AS class_name, c.level_code, c.monthly_fee AS class_fee FROM enrollments e JOIN classes c ON c.id = e.class_id
             WHERE e.student_id = ? AND e.school_year_id = ? AND e.school_id = ?',
            [$studentId, $yearId ?? SchoolYear::currentId(), sid()]
        );
    }

    /** كل تسجيلات التلميذ (تاريخه الدراسي)، الأحدث أولاً */
    public static function history(int $studentId): array
    {
        return DB::all(
            'SELECT e.*, c.name AS class_name, y.name AS year_name FROM enrollments e JOIN classes c ON c.id = e.class_id
             JOIN school_years y ON y.id = e.school_year_id WHERE e.student_id = ? AND e.school_id = ? ORDER BY y.start_year DESC',
            [$studentId, sid()]
        );
    }

    /**
     * تلاميذ قسم (عبر تسجيلاتهم فيه). المؤرشفون يُستبعدون من أقسام السنة الحالية فقط:
     * كشوف السنوات الماضية تبقى كاملة حتى لو غادر بعض التلاميذ بعدها.
     */
    public static function byClass(int $classId, bool $activeOnly = true): array
    {
        $cur = SchoolYear::currentId();
        return DB::all(
            'SELECT s.id, s.full_name, s.school_number, s.gender, s.guardian_name, s.guardian_phone, s.guardian2_name, s.guardian2_phone,
                    s.primary_guardian, s.archived_at, s.photo, s.birth_date, s.national_id,
                    e.id AS enrollment_id, e.monthly_fee, e.fee_note, e.decision, c.monthly_fee AS class_fee
             FROM enrollments e JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id
             WHERE e.class_id = ? AND e.school_id = ?' . ($activeOnly ? " AND (s.archived_at IS NULL OR e.school_year_id <> $cur)" : '') . '
             ORDER BY s.full_name',
            [$classId, sid()]
        );
    }

    /** إنشاء أو تحديث تسجيل التلميذ في سنة القسم */
    public static function enroll(int $studentId, array $class, array $extra = []): int
    {
        $yearId = (int) $class['school_year_id'];
        $existing = DB::one('SELECT id FROM enrollments WHERE student_id = ? AND school_year_id = ? AND school_id = ?', [$studentId, $yearId, sid()]);
        if ($existing) {
            DB::update('enrollments', ['class_id' => (int) $class['id']] + $extra, (int) $existing['id']);
            return (int) $existing['id'];
        }
        return DB::insert('enrollments', ['student_id' => $studentId, 'school_year_id' => $yearId, 'class_id' => (int) $class['id']] + $extra);
    }

    public static function duplicateField(string $field, string $value, int $exceptId = 0): bool
    {
        if (!in_array($field, ['national_id', 'school_number'], true)) {
            return false;
        }
        return (int) DB::value("SELECT COUNT(*) FROM students WHERE $field = ? AND id <> ? AND school_id = ?", [$value, $exceptId, sid()]) > 0;
    }

    public static function nextSchoolNumber(): int
    {
        return (int) DB::value('SELECT COALESCE(MAX(school_number), 0) FROM students WHERE school_id = ?', [sid()]) + 1;
    }

    /** عدد الأيام بعد الأرشفة قبل السماح بالحذف النهائي (إعداد المدرسة) */
    public static function purgeAfterDays(): int
    {
        return max(0, (int) Settings::get('purge_after_days', 30));
    }

    /** هل يمكن حذف المؤرشف نهائياً الآن؟ [bool, سبب المنع] */
    public static function canPurge(array $s): array
    {
        if (empty($s['archived_at'])) {
            return [false, __('archivez_d_abord_l_eleve')];
        }
        $days = self::purgeAfterDays();
        $allowed = date('Y-m-d H:i:s', strtotime((string) $s['archived_at'] . " +$days days"));
        if ($allowed > date('Y-m-d H:i:s')) {
            return [false, __('la_suppression_definitive_est_possible') . date_ar(substr($allowed, 0, 10)) . ' (' . $days . __('jours_apres_l_archivage')];
        }
        $paid = (int) DB::value('SELECT COUNT(*) FROM payments p JOIN enrollments e ON e.id = p.enrollment_id WHERE e.student_id = ? AND p.school_id = ?', [(int) $s['id'], sid()]);
        if ($paid > 0) {
            return [false, __('il_a') . $paid . __('paiement_s_enregistre_s_il_reste')];
        }
        return [true, null];
    }

    /** إحصائيات عامة للسنة */
    public static function stats(int $yearId): array
    {
        $row = DB::one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN s.gender = 'male' THEN 1 ELSE 0 END) AS male,
                    SUM(CASE WHEN s.gender = 'female' THEN 1 ELSE 0 END) AS female
             FROM students s " . enr_join($yearId) . ' WHERE ' . ACTIVE_STUDENT . ' AND s.school_id = ?',
            [sid()]
        );
        return ['total' => (int) ($row['total'] ?? 0), 'male' => (int) ($row['male'] ?? 0), 'female' => (int) ($row['female'] ?? 0)];
    }
}
