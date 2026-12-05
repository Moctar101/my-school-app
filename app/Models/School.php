<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/** عمليات على مدرسة كاملة (للمالك: الحذف، مدرسة العرض، الاسترجاع من نسخة احتياطية) */
final class School
{
    /**
     * جداول بيانات المدرسة بترتيب الحذف الآمن (الأبناء قبل الآباء، حسب المفاتيح الأجنبية).
     * ترتيب الإدراج عند الاسترجاع هو العكس.
     */
    public const DATA_TABLES = [
        'tt_entries', 'tt_hours', 'tt_unavailable', 'tt_periods', 'grade_log', 'results', 'attendance_students', 'payments', 'teacher_assignments', 'enrollments', 'students',
        'subject_plans', 'staff_attendance', 'salaries', 'expenses', 'expense_categories', 'users', 'employees',
        'classes', 'subjects', 'school_years', 'settings',
    ];

    /** جداول أُضيفت بعد الإطلاق: النسخ الاحتياطية الأقدم لا تحتويها فتُسترجع فارغة */
    public const LATER_TABLES = ['tt_entries', 'tt_hours', 'tt_unavailable', 'tt_periods'];

    /** تصنيفات المصاريف الجاهزة لكل مدرسة جديدة */
    public const EXPENSE_CATEGORIES = ['expcat.0', 'expcat.1', 'expcat.2', 'expcat.3', 'expcat.4', 'expcat.5', 'expcat.6'];

    /**
     * حذف كل بيانات مدرسة. $keepUsers: يبقي حسابات الدخول غير المرتبطة بموظفين (لإعادة تعيين مدرسة العرض).
     * يجب استدعاؤها داخل معاملة.
     */
    public static function wipe(int $schoolId, bool $keepUsers = false): void
    {
        foreach (self::DATA_TABLES as $t) {
            if ($t === 'users' && $keepUsers) {
                DB::run('DELETE FROM users WHERE school_id = ? AND employee_id IS NOT NULL', [$schoolId]);
                continue;
            }
            DB::run("DELETE FROM `$t` WHERE school_id = ?", [$schoolId]);
        }
    }

    public static function seedExpenseCategories(int $schoolId): void
    {
        foreach (array_map(static fn($k) => __($k), self::EXPENSE_CATEGORIES) as $i => $name) {
            DB::run('INSERT IGNORE INTO expense_categories (school_id, name, display_order) VALUES (?, ?, ?)', [$schoolId, $name, $i + 1]);
        }
    }

    /** رمز مدرسة متاح مشتق من نص (لمدرسة العرض أو الاقتراح عند التسجيل) */
    public static function freeCode(string $base): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($base)), '-') ?: 'school';
        $base = substr($base, 0, 16);
        $code = $base;
        for ($i = 2; (int) DB::value('SELECT COUNT(*) FROM schools WHERE code = ?', [$code]) > 0; $i++) {
            $code = $base . '-' . $i;
        }
        return $code;
    }
}
