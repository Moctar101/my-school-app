<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

final class Payment
{
    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT p.*, s.full_name, s.school_number, s.class_id, s.monthly_fee, c.name AS class_name, c.monthly_fee AS class_fee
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
            'SELECT p.*, s.full_name, s.school_number, s.national_id, s.class_id, s.guardian_name, s.guardian_phone,
                    s.monthly_fee, c.monthly_fee AS class_fee, c.name AS class_name, u.full_name AS created_by_name
             FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.school_id = ? AND p.id IN (' . DB::placeholders($ids) . ') ORDER BY p.period, p.id',
            [sid(), ...$ids]
        );
    }

    /**
     * الرسوم الشهرية المدفوعة لتلميذ ضمن مدى: period => [amount (المجموع), count, id (آخر دفعة), paid_at (آخر تاريخ)]
     * (قد يكون للشهر الواحد عدة دفعات جزئية)
     */
    public static function paidMap(int $studentId, string $from, string $to): array
    {
        $out = [];
        foreach (DB::all(
            "SELECT id, period, amount, paid_at FROM payments
             WHERE student_id = ? AND school_id = ? AND fee_type = 'monthly' AND period BETWEEN ? AND ? ORDER BY period, id",
            [$studentId, sid(), $from, $to]
        ) as $p) {
            self::accumulate($out, substr((string) $p['period'], 0, 10), $p);
        }
        return $out;
    }

    /** مصفوفة الرسوم الشهرية لقسم: [student_id][period] => نفس بنية paidMap */
    public static function matrixForClass(int $classId, string $from, string $to): array
    {
        $rows = DB::all(
            "SELECT p.id, p.student_id, p.period, p.amount, p.paid_at FROM payments p
             JOIN students s ON s.id = p.student_id
             WHERE s.class_id = ? AND p.school_id = ? AND p.fee_type = 'monthly' AND p.period BETWEEN ? AND ? ORDER BY p.id",
            [$classId, sid(), $from, $to]
        );
        $m = [];
        foreach ($rows as $r) {
            $sid = (int) $r['student_id'];
            $m[$sid] ??= [];
            self::accumulate($m[$sid], substr((string) $r['period'], 0, 10), $r);
        }
        return $m;
    }

    private static function accumulate(array &$map, string $period, array $p): void
    {
        $cur = $map[$period] ?? ['amount' => 0.0, 'count' => 0, 'id' => 0, 'paid_at' => ''];
        $cur['amount'] += (float) $p['amount'];
        $cur['count']++;
        $cur['id'] = (int) $p['id'];
        $cur['paid_at'] = max($cur['paid_at'], (string) $p['paid_at']);
        $map[$period] = $cur;
    }

    /** دفعات الرسوم الأخرى (تسجيل، نقل…) لتلميذ في السنة */
    public static function otherFees(int $studentId, string $from, string $to): array
    {
        return DB::all(
            "SELECT * FROM payments WHERE student_id = ? AND school_id = ? AND fee_type <> 'monthly' AND paid_at BETWEEN ? AND ?
             ORDER BY paid_at, id",
            [$studentId, sid(), $from, $to]
        );
    }

    public static function sumBetween(string $from, string $to): float
    {
        return (float) DB::value('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?', [sid(), $from, $to]);
    }

    /** التلاميذ النشطون في سنة مع ما يلزم لحساب الرسوم المستحقة */
    private static function activeStudents(int $yearId, ?int $classId): array
    {
        $sql = 'SELECT s.id, s.full_name, s.school_number, s.guardian_name, s.guardian_phone, s.monthly_fee, s.fee_note,
                       c.name AS class_name, c.monthly_fee AS class_fee
                FROM students s JOIN classes c ON c.id = s.class_id
                WHERE ' . ACTIVE_STUDENT . ' AND c.school_year_id = ? AND s.school_id = ?';
        $p = [$yearId, sid()];
        if ($classId) {
            $sql .= ' AND s.class_id = ?';
            $p[] = $classId;
        }
        return DB::all($sql . ' ORDER BY c.id, s.full_name', $p);
    }

    /** مجموع الرسوم الشهرية المدفوعة: [student_id][period] => amount */
    private static function sums(array $periods, ?int $classId, int $yearId): array
    {
        if (!$periods) {
            return [];
        }
        $sql = "SELECT p.student_id, p.period, SUM(p.amount) AS total FROM payments p
                JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
                WHERE p.school_id = ? AND p.fee_type = 'monthly' AND c.school_year_id = ? AND p.period IN (" . DB::placeholders($periods) . ')';
        $params = [sid(), $yearId, ...$periods];
        if ($classId) {
            $sql .= ' AND s.class_id = ?';
            $params[] = $classId;
        }
        $out = [];
        foreach (DB::all($sql . ' GROUP BY p.student_id, p.period', $params) as $r) {
            $out[(int) $r['student_id']][substr((string) $r['period'], 0, 10)] = (float) $r['total'];
        }
        return $out;
    }

    /**
     * تلاميذ لم يُكملوا رسوم شهر معين (غير مدفوع أو جزئي). المعفون مستثنون.
     * كل صف: بيانات التلميذ + due + paid + remaining + status
     */
    public static function unpaidFor(string $period, ?int $classId, int $yearId): array
    {
        $sums = self::sums([$period], $classId, $yearId);
        $out = [];
        foreach (self::activeStudents($yearId, $classId) as $s) {
            $due = Fee::due($s);
            $paid = $sums[(int) $s['id']][$period] ?? 0.0;
            $status = Fee::status($due, $paid);
            if ($status === 'unpaid' || $status === 'partial') {
                $out[] = $s + ['due' => $due, 'paid' => $paid, 'remaining' => Fee::remaining($due, $paid), 'status' => $status];
            }
        }
        return $out;
    }

    /**
     * المتأخرات المتراكمة: لكل تلميذ الأشهر غير المكتملة من بداية السنة حتى $upTo.
     * كل صف: بيانات التلميذ + months (قائمة الأشهر) + remaining (المجموع، null إن كانت الرسوم غير محددة)
     */
    public static function arrears(array $periods, ?int $classId, int $yearId): array
    {
        $sums = self::sums($periods, $classId, $yearId);
        $out = [];
        foreach (self::activeStudents($yearId, $classId) as $s) {
            $due = Fee::due($s);
            $months = [];
            $remaining = 0.0;
            foreach ($periods as $period) {
                $paid = $sums[(int) $s['id']][$period] ?? 0.0;
                $st = Fee::status($due, $paid);
                if ($st === 'unpaid' || $st === 'partial') {
                    $months[] = $period;
                    $remaining += (float) Fee::remaining($due, $paid);
                }
            }
            if ($months) {
                $out[] = $s + ['due' => $due, 'months' => $months, 'remaining' => $due === null ? null : $remaining];
            }
        }
        usort($out, static fn($a, $b) => count($b['months']) <=> count($a['months']) ?: strcmp($a['class_name'], $b['class_name']));
        return $out;
    }

    public static function recent(int $limit = 6): array
    {
        return DB::all(
            'SELECT p.id, p.amount, p.period, p.fee_type, p.paid_at, s.full_name, c.name AS class_name
             FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
             WHERE p.school_id = ? ORDER BY p.id DESC LIMIT ?',
            [sid(), $limit]
        );
    }
}
