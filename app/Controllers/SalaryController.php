<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Validator;

final class SalaryController extends Controller
{
    private function filters(): array
    {
        return [
            'from'        => $this->queryDate('from') ?? date('Y-m-01', strtotime('-2 months')),
            'to'          => $this->queryDate('to') ?? date('Y-m-t'),
            'employee_id' => $this->queryInt('employee_id'),
        ];
    }

    private function where(array $f): array
    {
        $w = ['s.school_id = ?', 's.date BETWEEN ? AND ?'];
        $p = [sid(), $f['from'], $f['to']];
        if ($f['employee_id']) {
            $w[] = 's.employee_id = ?';
            $p[] = $f['employee_id'];
        }
        return [implode(' AND ', $w), $p];
    }

    public function index(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) FROM salaries s WHERE $w", $p), 30);
        $employees = DB::all("SELECT id, full_name, role, salary_type, salary_amount, CASE WHEN archived_at IS NULL THEN 'active' ELSE 'inactive' END AS status
                              FROM employees WHERE school_id = ? ORDER BY archived_at IS NOT NULL, full_name", [sid()]);
        // الموظفون النشطون الذين لم يُصرف لهم راتب هذا الشهر
        $unpaid = DB::all(
            "SELECT e.id, e.full_name, e.role, e.salary_amount FROM employees e WHERE e.archived_at IS NULL AND e.school_id = ?
             AND NOT EXISTS (SELECT 1 FROM salaries s WHERE s.employee_id = e.id AND s.date BETWEEN ? AND ?) ORDER BY e.full_name",
            [sid(), date('Y-m-01'), date('Y-m-t')]
        );
        $this->view('salaries/index', [
            'pageTitle' => __('salaires'), 'f' => $f, 'pg' => $pg, 'employees' => $employees, 'unpaid' => $unpaid,
            'rows' => DB::all(
                "SELECT s.*, e.full_name AS employee_name, e.role AS employee_role FROM salaries s
                 JOIN employees e ON e.id = s.employee_id WHERE $w ORDER BY s.date DESC, s.id DESC LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]
            ),
            'total' => (float) DB::value("SELECT COALESCE(SUM(s.amount),0) FROM salaries s WHERE $w", $p),
        ]);
    }

    private function validated(): array
    {
        [$d, $err] = Validator::make($_POST, [
            'employee_id' => 'required|int|min:1',
            'salary_type' => 'required|in:monthly,hourly',
            'amount'      => 'required|numeric|min:1|max:100000000',
            'date'        => 'required|date',
            'note'        => 'nullable|string|max:255',
        ]);
        if (!$err && !DB::find('employees', (int) $d['employee_id'])) {
            $err['employee_id'] = __('employe_introuvable');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/salaries');
        }
        return $d;
    }

    public function store(): void
    {
        $d = $this->validated();
        $id = DB::insert('salaries', $d + ['paid_by' => Auth::id()]);
        Audit::log('create', 'salary', $id, ['employee_id' => $d['employee_id'], 'amount' => $d['amount']]);
        $this->flash('success', __('salaire_enregistre'));
        if (!empty($_POST['print'])) {
            $this->redirect('/salaries/' . $id . '/receipt');
        }
        $this->back('/salaries');
    }

    public function update(int $id): void
    {
        $old = DB::find('salaries', $id) ?? $this->notFound();
        $d = $this->validated();
        DB::update('salaries', $d, $id);
        Audit::log('update', 'salary', $id, ['from' => $old['amount'], 'to' => $d['amount']]);
        $this->flash('success', __('salaire_modifie'));
        $this->back('/salaries');
    }

    public function destroy(int $id): void
    {
        $old = DB::find('salaries', $id) ?? $this->notFound();
        DB::delete('salaries', $id);
        Audit::log('delete', 'salary', $id, ['employee_id' => $old['employee_id'], 'amount' => $old['amount']]);
        $this->flash('success', __('salaire_supprime'));
        $this->back('/salaries');
    }

    public function receipt(int $id): void
    {
        $s = DB::one(
            'SELECT s.*, e.full_name, e.phone, e.role, u.full_name AS paid_by_name FROM salaries s
             JOIN employees e ON e.id = s.employee_id LEFT JOIN users u ON u.id = s.paid_by WHERE s.id = ? AND s.school_id = ?',
            [$id, sid()]
        ) ?? $this->notFound();
        $label = ($s['salary_type'] === 'hourly' ? __('remuneration_horaire') : __('salaire_du_mois')) . ' ' . month_name((int) substr((string) $s['date'], 5, 2)) . ' ' . substr((string) $s['date'], 0, 4);
        $this->view('receipts/receipt', [
            'pageTitle' => __('recu_de_salaire'), 'type' => 'salary', 'auto' => false,
            'number' => 'S-' . str_pad((string) $s['id'], 6, '0', STR_PAD_LEFT),
            'party' => [__('field.employee_name') => $s['full_name'], __('fonction') => employee_role_label($s['role']), __('telephone') => $s['phone'] ?: '—'],
            'lines' => [['label' => $label, 'amount' => (float) $s['amount'], 'date' => $s['date'], 'note' => $s['note']]],
            'by' => $s['paid_by_name'] ?? '', 'backUrl' => url('/salaries'), 'signLabel' => __('signature_du_beneficiaire'),
        ], 'print');
    }

    public function export(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        Audit::log('export', 'salary');
        Csv::download('salaries', [__('n'), __('date'), __('employe'), __('fonction'), __('type'), __('montant'), __('remarques')], array_map(
            static fn($r) => [$r['id'], $r['date'], $r['employee_name'], employee_role_label($r['employee_role']), $r['salary_type'] === 'hourly' ? __('a_l_heure') : __('mensuel'), $r['amount'], $r['note']],
            DB::all("SELECT s.*, e.full_name AS employee_name, e.role AS employee_role FROM salaries s JOIN employees e ON e.id = s.employee_id WHERE $w ORDER BY s.date DESC", $p)
        ));
    }
}
