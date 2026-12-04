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

final class ExpenseController extends Controller
{
    private function filters(): array
    {
        return [
            'from'     => $this->queryDate('from') ?? date('Y-m-01'),
            'to'       => $this->queryDate('to') ?? date('Y-m-t'),
            'category' => mb_substr((string) $this->query('category', ''), 0, 50),
            'q'        => mb_substr((string) $this->query('q', ''), 0, 80),
        ];
    }

    private function where(array $f): array
    {
        $w = ['e.school_id = ?', 'e.date BETWEEN ? AND ?'];
        $p = [sid(), $f['from'], $f['to']];
        if ($f['category'] !== '') {
            $w[] = 'e.category = ?';
            $p[] = $f['category'];
        }
        if ($f['q'] !== '') {
            $w[] = "e.note LIKE ? ESCAPE '!'";
            $p[] = DB::like($f['q']);
        }
        return [implode(' AND ', $w), $p];
    }

    public function index(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) FROM expenses e WHERE $w", $p), 30);
        $this->view('expenses/index', [
            'pageTitle'  => 'المصاريف',
            'f'          => $f,
            'pg'         => $pg,
            'rows'       => DB::all(
                "SELECT e.*, u.full_name AS recorded_by_name FROM expenses e LEFT JOIN users u ON u.id = e.recorded_by
                 WHERE $w ORDER BY e.date DESC, e.id DESC LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]
            ),
            'total'      => (float) DB::value("SELECT COALESCE(SUM(e.amount),0) FROM expenses e WHERE $w", $p),
            'byCategory' => DB::all("SELECT COALESCE(e.category,'') AS category, SUM(e.amount) AS total FROM expenses e WHERE $w GROUP BY e.category ORDER BY total DESC", $p),
            'categories' => array_column(DB::all("SELECT DISTINCT category FROM expenses WHERE school_id = ? AND category IS NOT NULL AND category <> '' ORDER BY category", [sid()]), 'category'),
        ]);
    }

    private function validated(): array
    {
        [$d, $err] = Validator::make($_POST, [
            'amount'   => 'required|numeric|min:1|max:100000000',
            'date'     => 'required|date',
            'category' => 'required|string|max:50',
            'note'     => 'nullable|string|max:255',
        ]);
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/expenses');
        }
        return $d;
    }

    public function store(): void
    {
        $d = $this->validated();
        $id = DB::insert('expenses', $d + ['recorded_by' => Auth::id()]);
        Audit::log('create', 'expense', $id, ['amount' => $d['amount'], 'category' => $d['category']]);
        $this->flash('success', 'تم تسجيل المصروف.');
        $this->back('/expenses');
    }

    public function update(int $id): void
    {
        $old = DB::find('expenses', $id) ?? $this->notFound();
        $d = $this->validated();
        DB::update('expenses', $d, $id);
        Audit::log('update', 'expense', $id, ['from' => $old['amount'], 'to' => $d['amount']]);
        $this->flash('success', 'تم تعديل المصروف.');
        $this->back('/expenses');
    }

    public function destroy(int $id): void
    {
        $old = DB::find('expenses', $id) ?? $this->notFound();
        DB::delete('expenses', $id);
        Audit::log('delete', 'expense', $id, ['amount' => $old['amount'], 'category' => $old['category']]);
        $this->flash('success', 'تم حذف المصروف.');
        $this->back('/expenses');
    }

    public function receipt(int $id): void
    {
        $e = DB::one('SELECT e.*, u.full_name AS recorded_by_name FROM expenses e LEFT JOIN users u ON u.id = e.recorded_by WHERE e.id = ? AND e.school_id = ?', [$id, sid()]) ?? $this->notFound();
        $this->view('receipts/receipt', [
            'pageTitle' => 'وصل مصروف', 'type' => 'expense', 'auto' => false,
            'number' => 'E-' . str_pad((string) $e['id'], 6, '0', STR_PAD_LEFT),
            'party' => ['التصنيف' => $e['category']],
            'lines' => [['label' => $e['category'] ?: 'مصروف', 'amount' => (float) $e['amount'], 'date' => $e['date'], 'note' => $e['note']]],
            'by' => $e['recorded_by_name'] ?? '', 'backUrl' => url('/expenses'),
        ], 'print');
    }

    public function export(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        Audit::log('export', 'expense');
        Csv::download('expenses', ['الرقم', 'التاريخ', 'التصنيف', 'المبلغ', 'ملاحظات'], array_map(
            static fn($r) => [$r['id'], $r['date'], $r['category'], $r['amount'], $r['note']],
            DB::all("SELECT * FROM expenses e WHERE $w ORDER BY e.date DESC", $p)
        ));
    }
}
