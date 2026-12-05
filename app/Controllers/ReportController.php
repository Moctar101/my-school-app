<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Models\SchoolYear;

final class ReportController extends Controller
{
    /** التقرير المالي: المداخيل − (المصاريف + الرواتب) لفترة مختارة */
    public function finance(): void
    {
        [$yFrom, $yTo] = SchoolYear::range();
        $from = $this->queryDate('from') ?? $yFrom;
        $to = $this->queryDate('to') ?? min($yTo, date('Y-m-t'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $sum = static fn(string $sql) => (float) DB::value($sql, [sid(), $from, $to]);
        $income = $sum('SELECT COALESCE(SUM(amount),0) FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?');
        $expenses = $sum('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE school_id = ? AND date BETWEEN ? AND ?');
        $salaries = $sum('SELECT COALESCE(SUM(amount),0) FROM salaries WHERE school_id = ? AND date BETWEEN ? AND ?');

        $months = [];
        $collect = static function (string $sql, string $key) use (&$months, $from, $to) {
            foreach (DB::all($sql, [sid(), $from, $to]) as $r) {
                $k = substr((string) $r['d'], 0, 7);
                $months[$k][$key] = ($months[$k][$key] ?? 0) + (float) $r['amount'];
            }
        };
        $collect('SELECT paid_at AS d, amount FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?', 'income');
        $collect('SELECT date AS d, amount FROM expenses WHERE school_id = ? AND date BETWEEN ? AND ?', 'expenses');
        $collect('SELECT date AS d, amount FROM salaries WHERE school_id = ? AND date BETWEEN ? AND ?', 'salaries');
        ksort($months);

        $byClass = DB::all(
            'SELECT c.name, COUNT(*) AS n, SUM(p.amount) AS total FROM payments p
             JOIN enrollments e ON e.id = p.enrollment_id JOIN classes c ON c.id = e.class_id
             WHERE p.school_id = ? AND p.paid_at BETWEEN ? AND ? GROUP BY c.id, c.name ORDER BY c.name',
            [sid(), $from, $to]
        );
        $byCategory = DB::all(
            "SELECT COALESCE(ec.name, '') AS category, SUM(x.amount) AS total FROM expenses x LEFT JOIN expense_categories ec ON ec.id = x.category_id
             WHERE x.school_id = ? AND x.date BETWEEN ? AND ? GROUP BY ec.name ORDER BY total DESC",
            [sid(), $from, $to]
        );

        $byType = DB::all('SELECT fee_type AS k, SUM(amount) AS total FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ? GROUP BY fee_type ORDER BY total DESC', [sid(), $from, $to]);
        $byMethod = DB::all("SELECT COALESCE(method, 'cash') AS k, SUM(amount) AS total FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?
                             GROUP BY COALESCE(method, 'cash') ORDER BY total DESC", [sid(), $from, $to]);

        $data = [
            'pageTitle' => __('rapport_financier'), 'from' => $from, 'to' => $to, 'income' => $income, 'expenses' => $expenses,
            'salaries' => $salaries, 'net' => $income - $expenses - $salaries, 'months' => $months,
            'byClass' => $byClass, 'byCategory' => $byCategory, 'byType' => $byType, 'byMethod' => $byMethod,
        ];
        $this->view($this->query('print') === '1' ? 'reports/finance_print' : 'reports/finance', $data, $this->query('print') === '1' ? 'print' : 'app');
    }
}
