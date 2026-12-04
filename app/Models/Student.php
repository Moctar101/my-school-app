<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Paginator;

final class Student
{
    public const FIELDS = ['full_name', 'gender', 'birth_date', 'national_id', 'school_number', 'class_id',
        'guardian_name', 'guardian_phone', 'status', 'monthly_fee', 'fee_note'];

    /** بناء شروط البحث */
    private static function where(array $f): array
    {
        $w = ['s.school_id = ?'];
        $p = [sid()];
        if (!empty($f['class_id'])) {
            $w[] = 's.class_id = ?';
            $p[] = (int) $f['class_id'];
        } elseif (!empty($f['year_id'])) {
            $w[] = 'c.school_year_id = ?';
            $p[] = (int) $f['year_id'];
        }
        if (($f['status'] ?? '') === 'active') {
            $w[] = ACTIVE_STUDENT;
        } elseif (!empty($f['status'])) {
            $w[] = 's.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['gender'])) {
            $w[] = 's.gender = ?';
            $p[] = $f['gender'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = DB::like((string) $f['q']);
            $w[] = "(s.full_name LIKE ? ESCAPE '!' OR s.national_id LIKE ? ESCAPE '!' OR CAST(s.school_number AS CHAR) LIKE ? ESCAPE '!' OR s.guardian_phone LIKE ? ESCAPE '!')";
            array_push($p, $like, $like, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    public static function count(array $f): int
    {
        [$w, $p] = self::where($f);
        return (int) DB::value("SELECT COUNT(*) FROM students s JOIN classes c ON c.id = s.class_id WHERE $w", $p);
    }

    public static function search(array $f, ?Paginator $pg = null): array
    {
        [$w, $p] = self::where($f);
        $sql = "SELECT s.*, c.name AS class_name, c.monthly_fee AS class_fee FROM students s JOIN classes c ON c.id = s.class_id
                WHERE $w ORDER BY c.id, s.full_name";
        if ($pg) {
            $sql .= ' LIMIT ? OFFSET ?';
            $p[] = $pg->perPage;
            $p[] = $pg->offset();
        }
        return DB::all($sql, $p);
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT s.*, c.name AS class_name, c.school_year_id, c.monthly_fee AS class_fee, y.name AS year_name
             FROM students s JOIN classes c ON c.id = s.class_id
             LEFT JOIN school_years y ON y.id = c.school_year_id WHERE s.id = ? AND s.school_id = ?',
            [$id, sid()]
        );
    }

    public static function byClass(int $classId, bool $activeOnly = true): array
    {
        return DB::all(
            'SELECT s.id, s.full_name, s.school_number, s.gender, s.guardian_name, s.guardian_phone, s.status, s.photo, s.birth_date, s.national_id,
                    s.monthly_fee, s.fee_note, c.monthly_fee AS class_fee
             FROM students s JOIN classes c ON c.id = s.class_id WHERE s.class_id = ? AND s.school_id = ?' . ($activeOnly ? ' AND ' . ACTIVE_STUDENT : '') . ' ORDER BY s.full_name',
            [$classId, sid()]
        );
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

    /** إحصائيات عامة للسنة الحالية */
    public static function stats(int $yearId): array
    {
        $row = DB::one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN s.gender = 'male' THEN 1 ELSE 0 END) AS male,
                    SUM(CASE WHEN s.gender = 'female' THEN 1 ELSE 0 END) AS female
             FROM students s JOIN classes c ON c.id = s.class_id
             WHERE " . ACTIVE_STUDENT . " AND c.school_year_id = ? AND s.school_id = ?",
            [$yearId, sid()]
        );
        return ['total' => (int) ($row['total'] ?? 0), 'male' => (int) ($row['male'] ?? 0), 'female' => (int) ($row['female'] ?? 0)];
    }
}
