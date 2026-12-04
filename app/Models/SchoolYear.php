<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Settings;

final class SchoolYear
{
    public static function all(): array
    {
        return DB::all('SELECT y.*, (SELECT COUNT(*) FROM classes c WHERE c.school_year_id = y.id) AS classes_count
                        FROM school_years y WHERE y.school_id = ? ORDER BY y.name DESC', [sid()]);
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM school_years WHERE id = ? AND school_id = ?', [$id, sid()]);
    }

    /** السنة الدراسية الحالية (من الإعدادات، أو أحدث سنة) */
    public static function current(): ?array
    {
        static $cache = [];
        $key = sid();
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        $id = (int) Settings::get('current_year_id', 0);
        $cur = $id ? self::find($id) : null;
        if (!$cur) {
            // بدون إعداد: السنة التي فيها أكثر التلاميذ، ثم الأحدث
            $cur = DB::one(
                "SELECT y.* FROM school_years y LEFT JOIN classes c ON c.school_year_id = y.id
                 LEFT JOIN students s ON s.class_id = c.id
                 WHERE y.school_id = ? GROUP BY y.id, y.name, y.start_year, y.school_id
                 ORDER BY COUNT(s.id) DESC, y.id DESC LIMIT 1",
                [sid()]
            );
        }
        return $cache[$key] = $cur;
    }

    public static function currentId(): int
    {
        return (int) (self::current()['id'] ?? 0);
    }

    /** سنة البداية الميلادية للسنة الدراسية: من العمود أو من الاسم "2025-2026" */
    public static function startYear(?array $year = null): int
    {
        $year ??= self::current();
        if (!empty($year['start_year'])) {
            return (int) $year['start_year'];
        }
        if ($year && preg_match('/(20\d{2})/', (string) $year['name'], $m)) {
            return (int) $m[1];
        }
        $startMonth = (int) Settings::get('year_start_month', 10);
        return (int) date('n') >= $startMonth ? (int) date('Y') : (int) date('Y') - 1;
    }

    /**
     * أشهر السنة الدراسية مع السنة الميلادية الصحيحة لكل شهر.
     * (إصلاح خطأ قديم: كان دفع شهر أكتوبر في يناير يُسجَّل على أكتوبر من السنة التالية)
     * @return array<int,array{month:int,year:int,period:string,label:string,short:string}>
     */
    public static function months(?array $year = null): array
    {
        $start = (int) Settings::get('year_start_month', 10);
        $count = max(1, min(12, (int) Settings::get('year_months_count', 9)));
        $y = self::startYear($year);
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $m = (($start - 1 + $i) % 12) + 1;
            $yy = $y + intdiv($start - 1 + $i, 12);
            $out[] = [
                'month'  => $m,
                'year'   => $yy,
                'period' => sprintf('%04d-%02d-01', $yy, $m),
                'label'  => month_name($m) . ' ' . $yy,
                'short'  => month_name($m),
            ];
        }
        return $out;
    }

    /** الشهر الدراسي الحالي (أو أقرب شهر إن كنا في العطلة) */
    public static function currentPeriod(): string
    {
        $months = self::months();
        $now = date('Y-m-01');
        foreach ($months as $m) {
            if ($m['period'] === $now) {
                return $now;
            }
        }
        return $now < $months[0]['period'] ? $months[0]['period'] : end($months)['period'];
    }

    public static function range(?array $year = null): array
    {
        $months = self::months($year);
        $last = end($months)['period'];
        return [$months[0]['period'], date('Y-m-t', strtotime($last))];
    }
}
