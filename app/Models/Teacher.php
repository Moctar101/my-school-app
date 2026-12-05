<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;

/**
 * الأستاذ: حساب (users.role_id = 4) مرتبط بملفه في الموظفين (users.employee_id)،
 * وإسناداته في teacher_assignments (قسم × مادة) للسنة الحالية.
 *
 * قفل النقاط: يحدد المدير تاريخاً لكل فصل (grade_lock_1..3). بعده لا يعدّل الأستاذ
 * إلا إذا منحه المدير إذناً مؤقتاً على الإسناد (unlocked_until).
 */
final class Teacher
{
    /** ملف الأستاذ المتصل (موظف غير مؤرشف) أو null */
    public static function me(): ?array
    {
        $u = Auth::user();
        if (!$u || (int) $u['role_id'] !== Auth::TEACHER || empty($u['employee_id'])) {
            return null;
        }
        return DB::one('SELECT * FROM employees WHERE id = ? AND school_id = ? AND archived_at IS NULL', [(int) $u['employee_id'], sid()]);
    }

    /** إسنادات أستاذ في السنة الحالية مرتبة بالقسم ثم بالمادة */
    public static function assignments(int $employeeId): array
    {
        return DB::all(
            'SELECT ta.id, ta.class_id, ta.subject_id, ta.unlocked_until, c.name AS class_name, c.level_code, c.series,
                    ' . subject_sql('s') . ' AS subject_name,
                    (SELECT COUNT(*) FROM enrollments e JOIN students st ON st.id = e.student_id
                      WHERE e.class_id = c.id AND st.archived_at IS NULL) AS students_count
             FROM teacher_assignments ta
             JOIN classes c ON c.id = ta.class_id
             JOIN subjects s ON s.id = ta.subject_id
             WHERE ta.school_id = ? AND ta.employee_id = ? AND c.school_year_id = ?
             ORDER BY c.name, s.display_order, s.id',
            [sid(), $employeeId, SchoolYear::currentId()]
        );
    }

    /** الإسناد (أستاذ، قسم، مادة) في السنة الحالية أو null */
    public static function assignment(int $employeeId, int $classId, int $subjectId): ?array
    {
        return DB::one(
            'SELECT ta.* FROM teacher_assignments ta JOIN classes c ON c.id = ta.class_id
             WHERE ta.school_id = ? AND ta.employee_id = ? AND ta.class_id = ? AND ta.subject_id = ? AND c.school_year_id = ?',
            [sid(), $employeeId, $classId, $subjectId, SchoolYear::currentId()]
        );
    }

    /** تاريخ قفل النقاط لفصل (Y-m-d) أو null إن لم يحدده المدير */
    public static function lockDate(int $term): ?string
    {
        $d = (string) Settings::get('grade_lock_' . $term, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
    }

    /** هل الإذن المؤقت من المدير ساري الآن؟ */
    public static function unlocked(array $assignment): bool
    {
        return !empty($assignment['unlocked_until']) && strtotime((string) $assignment['unlocked_until']) > time();
    }

    /** مقفل للأستاذ: مرّ تاريخ القفل ولا إذن ساري */
    public static function locked(array $assignment, int $term): bool
    {
        $d = self::lockDate($term);
        return $d !== null && today() > $d && !self::unlocked($assignment);
    }

    /** نص الحالة المعروض للأستاذ فوق جدول الدرجات */
    public static function lockInfo(array $assignment, int $term): string
    {
        $d = self::lockDate($term);
        if ($d === null) {
            return '';
        }
        if (self::unlocked($assignment) && today() > $d) {
            return __('le_directeur_vous_autorise_a_modifier') . date_ar((string) $assignment['unlocked_until'], true) . '.';
        }
        if (today() > $d) {
            return __('notes_du_trimestre_verrouillees') . term_label($term) . __('depuis_le') . date_ar($d) . __('pour_modifier_demandez_une_autorisation');
        }
        return __('date_limite_de_saisie_des_notes') . term_label($term) . ': ' . date_ar($d) . '.';
    }

    /** الأساتذة (موظفون بوظيفة مدرس، غير مؤرشفين) */
    public static function staff(): array
    {
        return DB::all(
            "SELECT e.id, e.full_name, e.specialty, u.id AS user_id, u.username
             FROM employees e LEFT JOIN users u ON u.employee_id = e.id
             WHERE e.school_id = ? AND e.role = 'teacher' AND e.archived_at IS NULL ORDER BY e.full_name",
            [sid()]
        );
    }
}
