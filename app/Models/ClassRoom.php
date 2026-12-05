<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

final class ClassRoom
{
    /** أقسام سنة معينة (الحالية افتراضياً) مع عدد التلاميذ */
    public static function forYear(?int $yearId = null): array
    {
        $yearId ??= SchoolYear::currentId();
        return DB::all(
            "SELECT c.*, y.name AS year_name,
                    (SELECT COUNT(*) FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.class_id = c.id AND " . ACTIVE_STUDENT . ") AS students_count
             FROM classes c LEFT JOIN school_years y ON y.id = c.school_year_id
             WHERE c.school_year_id = ? AND c.school_id = ? ORDER BY " . Curriculum::orderSql('c.level_code') . ", c.series, c.id",
            [$yearId, sid()]
        );
    }

    public static function all(): array
    {
        return DB::all(
            "SELECT c.*, y.name AS year_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = c.id) AS students_count
             FROM classes c LEFT JOIN school_years y ON y.id = c.school_year_id
             WHERE c.school_id = ? ORDER BY y.start_year DESC, " . Curriculum::orderSql('c.level_code') . ", c.series, c.id",
            [sid()]
        );
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT c.*, y.name AS year_name FROM classes c LEFT JOIN school_years y ON y.id = c.school_year_id WHERE c.id = ? AND c.school_id = ?',
            [$id, sid()]
        );
    }

    public static function existsInYear(string $name, int $yearId, int $exceptId = 0): bool
    {
        return (int) DB::value(
            'SELECT COUNT(*) FROM classes WHERE name = ? AND school_year_id = ? AND id <> ? AND school_id = ?',
            [$name, $yearId, $exceptId, sid()]
        ) > 0;
    }

    /** قائمة id => الاسم للاستخدام في القوائم المنسدلة */
    public static function options(?int $yearId = null): array
    {
        $out = [];
        foreach (self::forYear($yearId) as $c) {
            $out[(int) $c['id']] = $c['name'];
        }
        return $out;
    }
}
