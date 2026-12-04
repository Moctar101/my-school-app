<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

final class Payment
{
    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT p.*, s.full_name, s.school_number, s.class_id, c.name AS class_name
             FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
             WHERE p.id = ? AND p.school_id = ?',
            [$id, sid()]
        );
    }

    /** @param int[] $ids */
    public static function byIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || count($ids) > 24) {
            return [];
        }
        return DB::all(
            'SELECT p.*, s.full_name, s.school_number, s.national_id, s.class_id, c.name AS class_name, u.full_name AS created_by_name
             FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.school_id = ? AND p.id IN (' . DB::placeholders($ids) . ') ORDER BY p.period',
            [sid(), ...$ids]
        );
    }

    /** الفترات المدفوعة لتلميذ ضمن مدى زمني: period => payment */
    public static function paidMap(int $studentId, string $from, string $to): array
    {
        $out = [];
        foreach (DB::all(
            'SELECT * FROM payments WHERE student_id = ? AND school_id = ? AND period BETWEEN ? AND ? ORDER BY period',
            [$studentId, sid(), $from, $to]
        ) as $p) {
            $out[substr((string) $p['period'], 0, 10)] = $p;
        }
        return $out;
    }

    /** مصفوفة الدفعات لقسم: [student_id][period] => payment */
    public static function matrixForClass(int $classId, string $from, string $to): array
    {
        $rows = DB::all(
            'SELECT p.id, p.student_id, p.period, p.amount, p.paid_at FROM payments p
             JOIN students s ON s.id = p.student_id
             WHERE s.class_id = ? AND p.school_id = ? AND p.period BETWEEN ? AND ?',
            [$classId, sid(), $from, $to]
        );
        $m = [];
        foreach ($rows as $r) {
            $m[(int) $r['student_id']][substr((string) $r['period'], 0, 10)] = $r;
        }
        return $m;
    }

    public static function sumBetween(string $from, string $to): float
    {
        return (float) DB::value('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?', [sid(), $from, $to]);
    }

    /** تلاميذ لم يدفعوا شهراً معيناً */
    public static function unpaidFor(string $period, ?int $classId, int $yearId): array
    {
        $sql = "SELECT s.id, s.full_name, s.school_number, s.guardian_name, s.guardian_phone, c.name AS class_name
                FROM students s JOIN classes c ON c.id = s.class_id
                WHERE " . ACTIVE_STUDENT . " AND c.school_year_id = ? AND s.school_id = ?
                  AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.student_id = s.id AND p.period = ?)";
        $p = [$yearId, sid(), $period];
        if ($classId) {
            $sql .= ' AND s.class_id = ?';
            $p[] = $classId;
        }
        return DB::all($sql . ' ORDER BY c.name, s.full_name', $p);
    }

    public static function recent(int $limit = 6): array
    {
        return DB::all(
            'SELECT p.id, p.amount, p.period, p.paid_at, s.full_name, c.name AS class_name
             FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
             WHERE p.school_id = ? ORDER BY p.id DESC LIMIT ?',
            [sid(), $limit]
        );
    }
}
