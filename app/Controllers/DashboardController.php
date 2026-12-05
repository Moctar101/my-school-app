<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Models\ClassRoom;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;

final class DashboardController extends Controller
{
    public function index(): void
    {
        if (\App\Core\Auth::hasRole([\App\Core\Auth::TEACHER])) {
            $this->redirect('/teacher');
        }
        $year = SchoolYear::current();
        $yearId = (int) ($year['id'] ?? 0);
        $today = today();
        $data = ['pageTitle' => __('accueil'), 'year' => $year, 'today' => $today];
        // بنية المدرسة: الأساتذة والأقسام والمواد المدرَّسة هذه السنة
        $data['counts'] = [
            'teachers' => (int) DB::value("SELECT COUNT(*) FROM employees WHERE school_id = ? AND role = 'teacher' AND archived_at IS NULL", [sid()]),
            'classes'  => (int) DB::value('SELECT COUNT(*) FROM classes WHERE school_id = ? AND school_year_id = ?', [sid(), $yearId]),
            'subjects' => (int) DB::value(
                "SELECT COUNT(DISTINCT sp.subject_id) FROM subject_plans sp JOIN classes c ON c.school_id = sp.school_id AND c.level_code = sp.level_code
                   AND COALESCE(sp.series, '') = COALESCE(c.series, '') WHERE sp.school_id = ? AND c.school_year_id = ?",
                [sid(), $yearId]
            ),
            'accounts' => (int) DB::value('SELECT COUNT(*) FROM users WHERE school_id = ? AND role_id = 4 AND is_active = 1', [sid()]),
        ];

        if (can([Auth::ADMIN, Auth::OBSERVER])) {
            $data['students'] = Student::stats($yearId);
            $absentRows = DB::all(
                "SELECT e.class_id, COUNT(DISTINCT a.enrollment_id) AS n FROM attendance_students a
                 JOIN enrollments e ON e.id = a.enrollment_id WHERE a.school_id = ? AND a.date = ? AND a.status <> 'late' GROUP BY e.class_id",
                [sid(), $today]
            );
            $absentByClass = array_column($absentRows, 'n', 'class_id');
            $data['absentToday'] = array_sum(array_map('intval', $absentByClass));
            $classes = ClassRoom::forYear($yearId);
            foreach ($classes as &$c) {
                $c['absent'] = (int) ($absentByClass[$c['id']] ?? 0);
            }
            unset($c);
            $data['classes'] = $classes;
            $data['employees'] = (int) DB::value('SELECT COUNT(*) FROM employees WHERE archived_at IS NULL AND school_id = ?', [sid()]);
            $data['rollDone'] = (int) DB::value('SELECT COUNT(*) FROM attendance_students WHERE date = ? AND school_id = ?', [$today, sid()]) > 0;
        }

        if (can([Auth::ADMIN, Auth::ACCOUNTANT])) {
            $monthStart = date('Y-m-01');
            $monthEnd = date('Y-m-t');
            $data['incomeMonth'] = Payment::sumBetween($monthStart, $monthEnd);
            $data['expensesMonth'] = (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE school_id = ? AND date BETWEEN ? AND ?', [sid(), $monthStart, $monthEnd])
                + (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM salaries WHERE school_id = ? AND date BETWEEN ? AND ?', [sid(), $monthStart, $monthEnd]);
            $period = SchoolYear::currentPeriod();
            $data['currentPeriod'] = $period;
            $data['unpaidCount'] = count(Payment::unpaidFor($period, null, $yearId));
            $data['recentPayments'] = Payment::recent(6);

            // مقارنة شهرية على مدى السنة الدراسية
            [$from, $to] = SchoolYear::range($year);
            $inc = $this->monthly('SELECT paid_at AS d, amount FROM payments WHERE school_id = ? AND paid_at BETWEEN ? AND ?', $from, $to);
            $exp = $this->monthly('SELECT date AS d, amount FROM expenses WHERE school_id = ? AND date BETWEEN ? AND ?', $from, $to);
            $sal = $this->monthly('SELECT date AS d, amount FROM salaries WHERE school_id = ? AND date BETWEEN ? AND ?', $from, $to);
            $chart = ['labels' => [], 'series' => [['name' => __('recettes'), 'values' => []], ['name' => __('depenses_et_salaires'), 'values' => []]]];
            foreach (SchoolYear::months($year) as $m) {
                $k = substr($m['period'], 0, 7);
                $chart['labels'][] = $m['short'];
                $chart['series'][0]['values'][] = round($inc[$k] ?? 0);
                $chart['series'][1]['values'][] = round(($exp[$k] ?? 0) + ($sal[$k] ?? 0));
            }
            $data['chart'] = $chart;
        }

        $this->view('dashboard/index', $data);
    }

    public function legacy(): void
    {
        $this->redirect('/');
    }

    /** تجميع المبالغ حسب الشهر (YYYY-MM) في PHP لتفادي اختلاف دوال التاريخ بين قواعد البيانات */
    private function monthly(string $sql, string $from, string $to): array
    {
        $out = [];
        foreach (DB::all($sql, [sid(), $from, $to]) as $r) {
            $k = substr((string) $r['d'], 0, 7);
            $out[$k] = ($out[$k] ?? 0) + (float) $r['amount'];
        }
        return $out;
    }
}
