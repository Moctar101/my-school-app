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
use App\Models\Fee;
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
            $sum = 0.0;
            $count = 0;
            foreach ($students as $s) {
                $cell = $matrix[(int) $s['id']][$m['period']] ?? null;
                if ($cell) {
                    $sum += $cell['amount'];
                }
                if (in_array(Fee::status(Fee::due($s), (float) ($cell['amount'] ?? 0)), ['paid', 'exempt'], true)) {
                    $count++;
                }
            }
            $totals[$m['period']] = ['sum' => $sum, 'count' => $count];
        }
        $this->view('payments/index', [
            'pageTitle' => __('frais_mensuels'), 'classes' => $classes, 'class' => $class, 'months' => $months,
            'students' => $students, 'matrix' => $matrix, 'totals' => $totals,
            'currentPeriod' => SchoolYear::currentPeriod(), 'lateDay' => (int) Settings::get('late_day', 5),
        ]);
    }

    private function journalFilters(): array
    {
        $type = (string) $this->query('fee_type', '');
        $method = (string) $this->query('method', '');
        return [
            'from' => $this->queryDate('from') ?? date('Y-m-01'),
            'to'   => $this->queryDate('to') ?? today(),
            'class_id' => $this->queryInt('class_id'),
            'q'    => mb_substr((string) $this->query('q', ''), 0, 80),
            'fee_type' => array_key_exists($type, Fee::types()) ? $type : '',
            'method' => array_key_exists($method, Fee::methods()) ? $method : '',
        ];
    }

    /** سجل الدفعات حسب تاريخ الدفع (اليومية) */
    public function journal(): void
    {
        $f = $this->journalFilters();
        $w = ['p.school_id = ?', 'p.paid_at BETWEEN ? AND ?'];
        $p = [sid(), $f['from'], $f['to']];
        if ($f['class_id']) {
            $w[] = 'e.class_id = ?';
            $p[] = $f['class_id'];
        }
        if ($f['fee_type']) {
            $w[] = 'p.fee_type = ?';
            $p[] = $f['fee_type'];
        }
        if ($f['method'] === 'cash') {
            $w[] = "(p.method IS NULL OR p.method = 'cash')";
        } elseif ($f['method']) {
            $w[] = 'p.method = ?';
            $p[] = $f['method'];
        }
        if ($f['q'] !== '') {
            $w[] = "(s.full_name LIKE ? ESCAPE '!' OR CAST(s.school_number AS CHAR) LIKE ? ESCAPE '!' OR p.reference LIKE ? ESCAPE '!')";
            $like = DB::like($f['q']);
            array_push($p, $like, $like, $like);
        }
        $base = 'FROM payments p JOIN enrollments e ON e.id = p.enrollment_id JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id
                 LEFT JOIN users u ON u.id = p.created_by WHERE ' . implode(' AND ', $w);
        $select = "SELECT p.*, e.student_id, s.full_name, s.school_number, c.name AS class_name, u.full_name AS created_by_name $base ORDER BY p.paid_at DESC, p.id DESC";

        if ($this->query('export') === '1') {
            Audit::log('export', 'payment');
            Csv::download('payments', [__('n_de_recu'), __('date_de_paiement'), __('libelle'), __('matricule'), __('eleve'), __('classe'), __('montant'), __('mode_de_paiement'), __('reference'), __('remarque'), __('saisi_par')],
                array_map(static fn($r) => [$r['id'], $r['paid_at'], Fee::lineLabel($r), $r['school_number'], $r['full_name'], $r['class_name'],
                    $r['amount'], Fee::methodLabel($r['method']), $r['reference'], $r['note'], $r['created_by_name']], DB::all($select, $p)));
        }
        $total = (float) DB::value("SELECT COALESCE(SUM(p.amount),0) $base", $p);
        $byMethod = DB::all("SELECT COALESCE(p.method, 'cash') AS method, SUM(p.amount) AS total $base GROUP BY COALESCE(p.method, 'cash') ORDER BY total DESC", $p);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) $base", $p), 30);
        $this->view('payments/journal', [
            'pageTitle' => __('historique_des_paiements'), 'f' => $f, 'pg' => $pg, 'total' => $total, 'classes' => ClassRoom::forYear(),
            'byMethod' => $byMethod,
            'rows' => DB::all($select . ' LIMIT ? OFFSET ?', [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /**
     * المتأخرون عن الدفع:
     *  - mode=month: من لم يُكمل رسوم شهر معين
     *  - mode=all: المتأخرات المتراكمة من بداية السنة حتى الشهر الحالي
     */
    public function unpaid(): void
    {
        $months = SchoolYear::months();
        $periods = array_column($months, 'period');
        $mode = $this->query('mode') === 'all' ? 'all' : 'month';
        $period = in_array($this->query('period'), $periods, true) ? (string) $this->query('period') : SchoolYear::currentPeriod();
        $classId = $this->queryInt('class_id');
        $yearId = SchoolYear::currentId();
        $school = (string) school_name();
        $tpl = (string) Settings::get('wa_reminder');

        if ($mode === 'all') {
            $upTo = array_values(array_filter($periods, static fn($x) => $x <= $period));
            $rows = Payment::arrears($upTo, $classId ?: null, $yearId);
            $label = __('jusqu_au') . period_label($period);
        } else {
            $rows = Payment::unpaidFor($period, $classId ?: null, $yearId);
            foreach ($rows as &$r) {
                $r['months'] = [$period];
            }
            unset($r);
            $label = period_label($period);
        }
        foreach ($rows as &$r) {
            $r['months_label'] = implode(__('p23'), array_map(static fn($x) => period_label($x, false), $r['months']));
            $r['wa'] = wa_link($r['wa_phone'], fill_template($tpl, [
                'guardian' => $r['wa_name'] ?: '', 'student' => $r['full_name'], 'class' => $r['class_name'],
                'months' => $r['months_label'], 'amount' => $r['remaining'] !== null ? money($r['remaining']) : '—', 'school' => $school,
            ]));
        }
        unset($r);
        $totalRemaining = array_sum(array_map(static fn($r) => (float) ($r['remaining'] ?? 0), $rows));

        if ($this->query('export') === '1') {
            Csv::download('unpaid', [__('matricule'), __('eleve'), __('classe'), __('parent_tuteur'), __('telephone_du_parent'), __('mois'), __('reste_a_payer')],
                array_map(static fn($r) => [$r['school_number'], $r['full_name'], $r['class_name'], $r['wa_name'], $r['wa_phone'],
                    $r['months_label'], $r['remaining']], $rows));
        }
        $view = $this->query('print') === '1' ? 'payments/unpaid_print' : 'payments/unpaid';
        $this->view($view, [
            'pageTitle' => __('retards_de_paiement'), 'months' => $months, 'period' => $period, 'label' => $label, 'mode' => $mode,
            'classId' => $classId, 'classes' => ClassRoom::forYear(), 'rows' => $rows, 'totalRemaining' => $totalRemaining,
        ], $view === 'payments/unpaid' ? 'app' : 'print');
    }

    public function create(): void
    {
        $studentId = $this->queryInt('student_id');
        $student = $studentId ? $this->enrolled($studentId) : null;
        $this->view('payments/create', [
            'pageTitle' => __('enregistrer_un_paiement'), 'student' => $student, 'months' => SchoolYear::months(),
            'state' => $student ? $this->monthState($student) : [],
            'preselect' => (string) $this->query('period', ''), 'classes' => ClassRoom::forYear(),
            'fee' => $student ? Fee::due($student) : ((float) Settings::get('monthly_fee', 0) ?: null),
            'feeType' => array_key_exists((string) $this->query('fee_type'), Fee::types()) ? (string) $this->query('fee_type') : 'monthly',
        ]);
    }

    /** التلميذ مع تسجيله في السنة الحالية (الدفع يكون دائماً على تسجيل السنة الحالية)، أو null */
    private function enrolled(int $studentId): ?array
    {
        $s = Student::find($studentId);
        return $s && (int) $s['school_year_id'] === SchoolYear::currentId() ? $s : null;
    }

    /** حالة كل شهر لتلميذ: period => [status, paid, remaining] */
    private function monthState(array $student): array
    {
        [$from, $to] = SchoolYear::range();
        $paid = Payment::paidMap((int) $student['enrollment_id'], $from, $to);
        $due = Fee::due($student);
        $out = [];
        foreach (SchoolYear::months() as $m) {
            $sum = (float) ($paid[$m['period']]['amount'] ?? 0);
            $out[$m['period']] = ['status' => Fee::status($due, $sum), 'paid' => $sum, 'remaining' => Fee::remaining($due, $sum)];
        }
        return $out;
    }

    public function store(): void
    {
        $type = (string) ($_POST['fee_type'] ?? 'monthly');
        $monthly = $type === 'monthly';
        [$d, $err] = Validator::make($_POST, [
            'student_id'  => 'required|int|min:1',
            'fee_type'    => 'nullable|in:' . implode(',', array_keys(Fee::types())),
            'monthly_fee' => ($monthly ? 'required' : 'nullable') . '|numeric|min:1|max:10000000',
            'amount'      => ($monthly ? 'nullable' : 'required') . '|numeric|min:1|max:10000000',
            'paid_at'     => 'required|date',
            'method'      => 'nullable|in:' . implode(',', array_keys(Fee::methods())),
            'reference'   => 'nullable|string|max:60',
            'note'        => 'nullable|string|max:255',
            'months'      => ($monthly ? 'required' : 'nullable') . '|array',
        ]);
        $back = ['student_id' => (int) ($_POST['student_id'] ?? 0) ?: null, 'fee_type' => $monthly ? null : $type];
        $student = !$err ? $this->enrolled((int) $d['student_id']) : null;
        if (!$err && !$student) {
            $err['student_id'] = __('eleve_introuvable_ou_non_inscrit_cette');
        }
        if (!$err && $d['paid_at'] > today()) {
            $err['paid_at'] = __('la_date_de_paiement_ne_peut');
        }
        $months = [];
        if (!$err && $monthly) {
            $valid = array_column(SchoolYear::months(), 'period');
            $months = array_values(array_unique(array_filter((array) ($d['months'] ?? []), static fn($m) => is_string($m) && in_array($m, $valid, true))));
            if (!$months) {
                $err['months'] = __('choisissez_au_moins_un_mois_de');
            }
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/payments/create', $back);
        }
        $common = ['enrollment_id' => (int) $student['enrollment_id'], 'paid_at' => $d['paid_at'], 'method' => $d['method'] ?: 'cash',
            'reference' => $d['reference'] ?: null, 'note' => $d['note'], 'created_by' => Auth::id()];

        if (!$monthly) {
            $id = DB::insert('payments', $common + ['fee_type' => $type, 'amount' => $d['amount'], 'period' => substr((string) $d['paid_at'], 0, 7) . '-01']);
            Audit::log('create', 'payment', $id, ['student' => $student['full_name'], 'type' => $type, 'amount' => $d['amount']]);
            $this->flash('success', __('enregistre') . Fee::typeLabel($type) . __('pour') . $student['full_name'] . __('d_un_montant_de') . money($d['amount']) . '.');
            $this->redirect('/payments/receipt', ['ids' => $id, 'auto' => 1]);
        }

        // الرسوم الشهرية: الفحص والإدراج داخل معاملة واحدة مع قفل التلميذ (يمنع الدفع المزدوج المتزامن)
        $amount = (float) $d['monthly_fee'];
        $result = DB::transaction(function () use ($student, $months, $amount, $common) {
            DB::one('SELECT id FROM enrollments WHERE id = ? AND school_id = ? FOR UPDATE', [(int) $student['enrollment_id'], sid()]);
            $state = $this->monthState($student);
            $problems = [];
            foreach ($months as $period) {
                $st = $state[$period];
                if ($st['status'] === 'paid' || $st['status'] === 'exempt') {
                    $problems[] = period_label($period, false) . ': ' . ($st['status'] === 'exempt' ? __('eleve_exonere') : __('deja_paye'));
                } elseif ($st['remaining'] !== null && $amount > $st['remaining'] + 0.001) {
                    $problems[] = period_label($period, false) . __('le_montant_depasse_le_reste_du') . money($st['remaining']) . ')';
                }
            }
            if ($problems) {
                return ['error' => $problems];
            }
            $ids = [];
            foreach ($months as $period) {
                $ids[] = DB::insert('payments', $common + ['fee_type' => 'monthly', 'amount' => $amount, 'period' => $period]);
            }
            return ['ids' => $ids];
        });
        if (isset($result['error'])) {
            $this->flash('danger', __('enregistrement_impossible') . implode("\n", $result['error']));
            $this->redirect('/payments/create', $back);
        }
        $ids = $result['ids'];
        Audit::log('create', 'payment', $ids[0], ['student' => $student['full_name'], 'months' => count($ids), 'amount' => $amount * count($ids)]);
        $this->flash('success', __('enregistre') . count($ids) . __('mois_pour') . $student['full_name'] . __('pour_un_total_de') . money($amount * count($ids)) . '.');
        $this->redirect('/payments/receipt', ['ids' => implode(',', $ids), 'auto' => 1]);
    }

    public function edit(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound(__('paiement_introuvable'));
        $this->view('payments/edit', ['pageTitle' => __('modifier_un_paiement'), 'p' => $p]);
    }

    public function update(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound();
        [$d, $err] = Validator::make($_POST, [
            'amount'    => 'required|numeric|min:1|max:10000000',
            'paid_at'   => 'required|date',
            'method'    => 'nullable|in:' . implode(',', array_keys(Fee::methods())),
            'reference' => 'nullable|string|max:60',
            'note'      => 'nullable|string|max:255',
        ]);
        if (!$err && $d['paid_at'] > today()) {
            $err['paid_at'] = __('la_date_de_paiement_ne_peut');
        }
        if (!$err && $p['fee_type'] === 'monthly') {
            $due = Fee::due($p);
            $others = (float) DB::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE enrollment_id = ? AND period = ? AND fee_type = 'monthly' AND id <> ? AND school_id = ?",
                [(int) $p['enrollment_id'], $p['period'], $id, sid()]);
            if ($due !== null && $due > 0 && $d['amount'] + $others > $due + 0.001) {
                $err['amount'] = __('le_montant_depasse_les_frais_du') . money($due) . (($others > 0) ? __('dont_deja_paye') . money($others) . __('dans_d_autres_paiements') : '') . ').';
            }
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/payments/' . $id . '/edit');
        }
        $d['method'] = $d['method'] ?: 'cash';
        DB::update('payments', $d, $id);
        Audit::log('update', 'payment', $id, ['from' => $p['amount'], 'to' => $d['amount']]);
        $this->flash('success', __('paiement_modifie'));
        $this->redirect('/payments', ['class_id' => $p['class_id']]);
    }

    public function destroy(int $id): void
    {
        $p = Payment::find($id) ?? $this->notFound();
        DB::delete('payments', $id);
        Audit::log('delete', 'payment', $id, ['student' => $p['full_name'], 'period' => $p['period'], 'type' => $p['fee_type'], 'amount' => $p['amount']]);
        $this->flash('success', __('paiement_supprime'));
        $this->redirect('/payments', ['class_id' => $p['class_id']]);
    }

    public function receipt(): void
    {
        $ids = explode(',', (string) $this->query('ids', ''));
        $payments = Payment::byIds($ids);
        if (!$payments || count(array_unique(array_column($payments, 'student_id'))) !== 1) {
            $this->notFound(__('recu_introuvable'));
        }
        $first = $payments[0];
        $due = Fee::due($first);
        [$from, $to] = SchoolYear::range(SchoolYear::find((int) $first['school_year_id']));
        $paidMap = Payment::paidMap((int) $first['enrollment_id'], $from, $to);
        $lines = [];
        foreach ($payments as $p) {
            $note = (string) ($p['note'] ?? '');
            if ($p['fee_type'] === 'monthly' && $due !== null && $due > 0) {
                $rem = Fee::remaining($due, (float) ($paidMap[substr((string) $p['period'], 0, 10)]['amount'] ?? 0));
                if ($rem > 0) {
                    $note = trim(__('paiement_partiel_reste') . money($rem) . ' ' . $note);
                }
            }
            $lines[] = ['label' => Fee::lineLabel($p), 'amount' => (float) $p['amount'], 'date' => $p['paid_at'], 'note' => $note];
        }
        $total = array_sum(array_column($lines, 'amount'));
        $number = 'R-' . str_pad((string) $first['id'], 6, '0', STR_PAD_LEFT);
        $party = [__('nom_complet') => $first['full_name'], __('matricule') => $first['school_number'], __('classe') => $first['class_name'],
            __('mode_de_paiement') => Fee::methodLabel($first['method']) . ($first['reference'] ? __('ref') . $first['reference'] : '')];
        $text = __('bonjour') . ($first['wa_name'] ?: '') . __('nous_confirmons_la_reception_de') . money($total) . __('pour_les_frais_de_l_eleve') . $first['full_name']
            . ' (' . $first['class_name'] . "):\n" . implode("\n", array_map(static fn($l) => '• ' . $l['label'] . ': ' . money($l['amount'], false), $lines))
            . __('recu_n') . $number . ' — ' . school_name();
        $this->view('receipts/receipt', [
            'pageTitle' => __('recu_de_paiement_des_frais'), 'type' => 'fees', 'auto' => $this->query('auto') === '1',
            'number' => $number, 'party' => $party, 'lines' => $lines,
            'by' => $first['created_by_name'] ?? '',
            'backUrl' => url('/payments', ['class_id' => $first['class_id'] ?? null]),
            'waLink' => wa_link($first['wa_phone'], $text),
        ], 'print');
    }

    /** كشف حساب التلميذ: المستحق والمدفوع والمتبقي لكل شهر + الرسوم الأخرى */
    public function statement(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound(__('eleve_introuvable'));
        $year = $s['school_year_id'] ? SchoolYear::find((int) $s['school_year_id']) : null;
        $year ?? $this->notFound(__('l_eleve_n_est_inscrit_dans'));
        [$from, $to] = SchoolYear::range($year);
        $due = Fee::due($s);
        $paid = Payment::paidMap((int) $s['enrollment_id'], $from, $to);
        $current = SchoolYear::currentPeriod();
        $rows = [];
        $tot = ['due' => 0.0, 'paid' => 0.0, 'remaining' => 0.0, 'overdue' => 0.0];
        foreach (SchoolYear::months($year) as $m) {
            $sum = (float) ($paid[$m['period']]['amount'] ?? 0);
            $st = Fee::status($due, $sum);
            $rem = Fee::remaining($due, $sum);
            $rows[] = ['label' => $m['label'], 'period' => $m['period'], 'due' => $due, 'paid' => $sum, 'remaining' => $rem, 'status' => $st,
                'paid_at' => $paid[$m['period']]['paid_at'] ?? null];
            $tot['due'] += (float) $due;
            $tot['paid'] += $sum;
            $tot['remaining'] += (float) $rem;
            if ($m['period'] <= $current && in_array($st, ['unpaid', 'partial'], true)) {
                $tot['overdue'] += (float) $rem;
            }
        }
        $others = Payment::otherFees((int) $s['enrollment_id']);
        $g = primary_guardian($s);
        $this->view('payments/statement', [
            'pageTitle' => __('releve_de_compte') . $s['full_name'], 's' => $s, 'due' => $due, 'rows' => $rows, 'tot' => $tot, 'others' => $others,
            'yearName' => $year['name'] ?? '', 'backUrl' => url('/students/' . $id),
            'waLink' => $tot['overdue'] > 0 ? wa_link($g['phone'], fill_template((string) Settings::get('wa_reminder'), [
                'guardian' => $g['name'], 'student' => $s['full_name'], 'class' => $s['class_name'],
                'months' => implode(__('p23'), array_map(static fn($r) => period_label($r['period'], false),
                    array_filter($rows, static fn($r) => $r['period'] <= $current && in_array($r['status'], ['unpaid', 'partial'], true)))),
                'amount' => money($tot['overdue']), 'school' => school_name(),
            ])) : null,
        ], 'print');
    }

    /** حالة أشهر تلميذ (لنموذج الدفع) */
    public function apiPaid(int $id): void
    {
        $s = $this->enrolled($id);
        if (!$s) {
            $this->json(['ok' => false, 'message' => __('introuvable_ou_non_inscrit_cette_annee')], 404);
        }
        $this->json(['ok' => true, 'student' => ['id' => (int) $s['id'], 'name' => $s['full_name'], 'class' => $s['class_name']],
            'due' => Fee::due($s), 'months' => $this->monthState($s)]);
    }
}
