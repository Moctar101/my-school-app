<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Settings;
use App\Core\Validator;
use App\Models\ClassRoom;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;

final class PaymentController extends Controller
{
    public function legacy(): void
    {
        $this->redirect('/payments');
    }

    /** جدول الرسوم: تلاميذ القسم × أشهر السنة الدراسية */
    public function index(): void
    {
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id', (int) ($classes[0]['id'] ?? 0));
        $class = $classId ? ClassRoom::find($classId) : null;
        $months = SchoolYear::months();
        [$from, $to] = SchoolYear::range();
        $students = $class ? Student::byClass($classId) : [];
        $matrix = $class ? Payment::matrixForClass($classId, $from, $to) : [];
        $totals = [];
        foreach ($months as $m) {
            $sum = 0;
            $count = 0;
            foreach ($matrix as $byPeriod) {
                if (isset($byPeriod[$m['period']])) {
                    $sum += (float) $byPeriod[$m['period']]['amount'];
                    $count++;
                }
            }
            $totals[$m['period']] = ['sum' => $sum, 'count' => $count];
        }
        $this->view('payments/index', [
            'pageTitle' => 'الرسوم الشهرية', 'classes' => $classes, 'class' => $class, 'months' => $months,
            'students' => $students, 'matrix' => $matrix, 'totals' => $totals,
            'currentPeriod' => SchoolYear::currentPeriod(), 'lateDay' => (int) Settings::get('late_day', 5),
        ]);
    }

    private function journalFilters(): array
    {
        return [
            'from' => $this->queryDate('from') ?? date('Y-m-01'),
            'to'   => $this->queryDate('to') ?? today(),
            'class_id' => $this->queryInt('class_id'),
            'q'    => mb_substr((string) $this->query('q', ''), 0, 80),
        ];
    }

    /** سجل الدفعات حسب تاريخ الدفع (اليومية) */
    public function journal(): void
    {
        $f = $this->journalFilters();
        $w = ['p.school_id = ?', 'p.paid_at BETWEEN ? AND ?'];
        $p = [sid(), $f['from'], $f['to']];
        if ($f['class_id']) {
            $w[] = 's.class_id = ?';
            $p[] = $f['class_id'];
        }
        if ($f['q'] !== '') {
            $w[] = "(s.full_name LIKE ? ESCAPE '!' OR CAST(s.school_number AS CHAR) LIKE ? ESCAPE '!')";
            $like = DB::like($f['q']);
            array_push($p, $like, $like);
        }
        $base = 'FROM payments p JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
                 LEFT JOIN users u ON u.id = p.created_by WHERE ' . implode(' AND ', $w);
        $select = "SELECT p.*, s.full_name, s.school_number, c.name AS class_name, u.full_name AS created_by_name $base ORDER BY p.paid_at DESC, p.id DESC";

        if ($this->query('export') === '1') {
            Audit::log('export', 'payment');
            Csv::download('payments', ['رقم الوصل', 'تاريخ الدفع', 'الشهر', 'الرقم المدرسي', 'التلميذ', 'القسم', 'المبلغ', 'ملاحظة', 'سجّلها'],
                array_map(static fn($r) => [$r['id'], $r['paid_at'], month_name((int) substr((string) $r['period'], 5, 2)) . ' ' . substr((string) $r['period'], 0, 4),
                    $r['school_number'], $r['full_name'], $r['class_name'], $r['amount'], $r['note'], $r['created_by_name']], DB::all($select, $p)));
        }
        $total = (float) DB::value("SELECT COALESCE(SUM(p.amount),0) $base", $p);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) $base", $p), 30);
        $this->view('payments/journal', [
            'pageTitle' => 'سجل الدفعات', 'f' => $f, 'pg' => $pg, 'total' => $total, 'classes' => ClassRoom::forYear(),
            'rows' => DB::all($select . ' LIMIT ? OFFSET ?', [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /** المتأخرون عن الدفع لشهر معين */
    public function unpaid(): void
    {
        $months = SchoolYear::months();
        $periods = array_column($months, 'period');
        $period = in_array($this->query('period'), $periods, true) ? $this->query('period') : SchoolYear::currentPeriod();
        $classId = $this->queryInt('class_id');
        $rows = Payment::unpaidFor($period, $classId ?: null, SchoolYear::currentId());
        $label = month_name((int) substr($period, 5, 2)) . ' ' . substr($period, 0, 4);
        if ($this->query('export') === '1') {
            Csv::download('unpaid', ['الرقم المدرسي', 'التلميذ', 'القسم', 'الوكيل', 'هاتف الوكيل', 'الشهر'],
                array_map(static fn($r) => [$r['school_number'], $r['full_name'], $r['class_name'], $r['guardian_name'], $r['guardian_phone'], $label], $rows));
        }
        $view = $this->query('print') === '1' ? 'payments/unpaid_print' : 'payments/unpaid';
        $this->view($view, [
            'pageTitle' => 'المتأخرون عن الدفع', 'months' => $months, 'period' => $period, 'label' => $label,
            'classId' => $classId, 'classes' => ClassRoom::forYear(), 'rows' => $rows,
        ], $view === 'payments/unpaid' ? 'app' : 'print');
    }

    public function create(): void
    {
        $studentId = $this->queryInt('student_id');
        $student = $studentId ? Student::find($studentId) : null;
        $paid = [];
        if ($student) {
            [$from, $to] = SchoolYear::range();
            $paid = Payment::paidMap((int) $student['id'], $from, $to);
        }
        $this->view('payments/create', [
            'pageTitle' => 'تسجيل دفعة', 'student' => $student, 'paid' => $paid, 'months' => SchoolYear::months(),
            'preselect' => (string) $this->query('period', ''), 'classes' => ClassRoom::forYear(),
            'fee' => (float) Settings::get('monthly_fee', 0),
        ]);
    }

    public function store(): void
    {
        [$d, $err] = Validator::make($_POST, [
            'student_id'  => 'required|int|min:1',
            'monthly_fee' => 'required|numeric|min:1|max:10000000',
            'paid_at'     => 'required|date',
            'note'        => 'nullable|string|max:255',
            'months'      => 'required|array',
        ]);
        $student = !$err ? Student::find((int) $d['student_id']) : null;
        if (!$err && !$student) {
            $err['student_id'] = 'التلميذ غير موجود.';
        }
        if (!$err && $d['paid_at'] > today()) {
            $err['paid_at'] = 'تاريخ الدفع لا يمكن أن يكون في المستقبل.';
        }
        $valid = array_column(SchoolYear::months(), 'period');
        $months = array_values(array_unique(array_filter((array) ($d['months'] ?? []), static fn($m) => is_string($m) && in_array($m, $valid, true))));
        if (!$err && !$months) {
            $err['months'] = 'اختر شهراً واحداً على الأقل من أشهر السنة الدراسية.';
        }
        if (!$err) {
            [$from, $to] = SchoolYear::range();
            $already = array_intersect($months, array_keys(Payment::paidMap((int) $student['id'], $from, $to)));
            if ($already) {
                $err['months'] = 'هذه الأشهر مدفوعة مسبقاً: ' . implode('، ', array_map(static fn($p) => month_name((int) substr($p, 5, 2)), $already));
            }
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/payments/create', ['student_id' => (int) ($_POST['student_id'] ?? 0) ?: null]);
        }
        $ids = DB::transaction(static function () use ($months, $d, $student) {
            $ids = [];
            foreach ($months as $period) {
                $ids[] = DB::insert('payments', [
                    'student_id' => (int) $student['id'], 'amount' => $d['monthly_fee'], 'period' => $period,
                    'paid_at' => $d['paid_at'], 'note' => $d['note'], 'created_by' => Auth::id(),
                ]);
            }
            return $ids;
        });
        Audit::log('create', 'payment', $ids[0], ['student' => $student['full_name'], 'months' => count($ids), 'amount' => $d['monthly_fee'] * count($ids)]);
        $this->flash('success', 'تم تسجيل ' . count($ids) . ' شهر لـ ' . $student['full_name'] . ' بمجموع ' . money($d['monthly_fee'] * count($ids)) . '.');
        $this->redirect('/payments/receipt', ['ids' => implode(',', $ids), 'auto' => 1]);
    }

    public function edit(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound('الدفعة غير موجودة.');
        $this->view('payments/edit', ['pageTitle' => 'تعديل دفعة', 'p' => $p]);
    }

    public function update(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound();
        [$d, $err] = Validator::make($_POST, [
            'amount'  => 'required|numeric|min:1|max:10000000',
            'paid_at' => 'required|date',
            'note'    => 'nullable|string|max:255',
        ]);
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/payments/' . $id . '/edit');
        }
        DB::update('payments', $d, $id);
        Audit::log('update', 'payment', $id, ['from' => $p['amount'], 'to' => $d['amount']]);
        $this->flash('success', 'تم تعديل الدفعة.');
        $this->redirect('/payments', ['class_id' => $p['class_id']]);
    }

    public function destroy(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound();
        DB::delete('payments', $id);
        Audit::log('delete', 'payment', $id, ['student' => $p['full_name'], 'period' => $p['period'], 'amount' => $p['amount']]);
        $this->flash('success', 'تم حذف الدفعة.');
        $this->redirect('/payments', ['class_id' => $p['class_id']]);
    }

    public function receipt(): void
    {
        $ids = explode(',', (string) $this->query('ids', ''));
        $payments = Payment::byIds($ids);
        if (!$payments || count(array_unique(array_column($payments, 'student_id'))) !== 1) {
            $this->notFound('الوصل غير موجود.');
        }
        $this->view('receipts/receipt', [
            'pageTitle' => 'وصل دفع الرسوم', 'type' => 'fees', 'auto' => $this->query('auto') === '1',
            'number' => 'R-' . str_pad((string) $payments[0]['id'], 6, '0', STR_PAD_LEFT),
            'party' => [
                'الاسم الكامل' => $payments[0]['full_name'], 'الرقم المدرسي' => $payments[0]['school_number'],
                'القسم' => $payments[0]['class_name'],
            ],
            'lines' => array_map(static fn($p) => [
                'label' => 'رسوم شهر ' . month_name((int) substr((string) $p['period'], 5, 2)) . ' ' . substr((string) $p['period'], 0, 4),
                'amount' => (float) $p['amount'], 'date' => $p['paid_at'], 'note' => $p['note'],
            ], $payments),
            'by' => $payments[0]['created_by_name'] ?? '',
            'backUrl' => url('/payments', ['class_id' => $payments[0]['class_id'] ?? null]),
        ], 'print');
    }

    /** الأشهر المدفوعة لتلميذ (لتعطيلها في نموذج الدفع) */
    public function apiPaid(int $id): void
    {
        $s = Student::find($id);
        if (!$s) {
            $this->json(['ok' => false, 'message' => 'غير موجود'], 404);
        }
        [$from, $to] = SchoolYear::range();
        $this->json(['ok' => true, 'student' => ['id' => (int) $s['id'], 'name' => $s['full_name'], 'class' => $s['class_name']],
            'paid' => array_keys(Payment::paidMap($id, $from, $to))]);
    }
}
