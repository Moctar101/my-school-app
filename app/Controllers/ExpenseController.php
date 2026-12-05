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

/**
 * المصاريف مصنّفة: تصنيفات جاهزة (رواتب، وقود، كهرباء وماء…) ويضيف المستخدم غيرها بكتابة اسم جديد.
 */
final class ExpenseController extends Controller
{
    private const FROM = 'FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id';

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
            $w[] = 'ec.name = ?';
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
        $from = self::FROM;
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) $from WHERE $w", $p), 30);
        $this->view('expenses/index', [
            'pageTitle'  => __('depenses'),
            'f'          => $f,
            'pg'         => $pg,
            'rows'       => DB::all(
                "SELECT e.*, ec.name AS category, u.full_name AS recorded_by_name $from LEFT JOIN users u ON u.id = e.recorded_by
                 WHERE $w ORDER BY e.date DESC, e.id DESC LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]
            ),
            'total'      => (float) DB::value("SELECT COALESCE(SUM(e.amount),0) $from WHERE $w", $p),
            'byCategory' => DB::all("SELECT COALESCE(ec.name,'') AS category, SUM(e.amount) AS total $from WHERE $w GROUP BY ec.name ORDER BY total DESC", $p),
            'categories' => array_column(DB::all('SELECT name FROM expense_categories WHERE school_id = ? ORDER BY display_order, name', [sid()]), 'name'),
            'catRows'    => DB::all('SELECT ec.id, ec.name, (SELECT COUNT(*) FROM expenses x WHERE x.category_id = ec.id) AS used
                                     FROM expense_categories ec WHERE ec.school_id = ? ORDER BY ec.display_order, ec.name', [sid()]),
        ]);
    }

    /** إضافة تصنيف مصاريف إلى القائمة الجاهزة */
    public function addCategory(): void
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
        if ($name === '' || mb_strlen($name) > 50) {
            $this->flash('danger', __('saisissez_le_nom_de_la_categorie'));
            $this->redirect('/expenses');
        }
        $exists = (int) DB::value('SELECT COUNT(*) FROM expense_categories WHERE school_id = ? AND name = ?', [sid(), $name]) > 0;
        $id = self::categoryId($name);
        if (!$exists) {
            Audit::log('create', 'expense', $id, ['category' => $name]);
        }
        $this->flash($exists ? 'info' : 'success', __($exists ? 'msg.category_exists' : 'msg.category_added', ['name' => $name]));
        $this->redirect('/expenses');
    }

    /** حذف تصنيف غير مستعمل */
    public function deleteCategory(int $id): void
    {
        $c = DB::one('SELECT * FROM expense_categories WHERE id = ? AND school_id = ?', [$id, sid()]) ?? $this->notFound();
        if ((int) DB::value('SELECT COUNT(*) FROM expenses WHERE category_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('danger', __('msg.category_used', ['name' => $c['name']]));
            $this->redirect('/expenses');
        }
        DB::run('DELETE FROM expense_categories WHERE id = ? AND school_id = ?', [$id, sid()]);
        Audit::log('delete', 'expense', $id, ['category' => $c['name']]);
        $this->flash('success', __('msg.category_deleted', ['name' => $c['name']]));
        $this->redirect('/expenses');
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
        $d['category_id'] = self::categoryId((string) $d['category']);
        unset($d['category']);
        return $d;
    }

    /** معرّف التصنيف بالاسم، ويُنشأ إن كان جديداً */
    public static function categoryId(string $name): int
    {
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 50);
        DB::run('INSERT IGNORE INTO expense_categories (school_id, name, display_order) VALUES (?, ?, 99)', [sid(), $name]);
        return (int) DB::value('SELECT id FROM expense_categories WHERE school_id = ? AND name = ?', [sid(), $name]);
    }

    public function store(): void
    {
        $d = $this->validated();
        $id = DB::insert('expenses', $d + ['recorded_by' => Auth::id()]);
        Audit::log('create', 'expense', $id, ['amount' => $d['amount'], 'category' => $d['category_id']]);
        $this->flash('success', __('depense_enregistree'));
        $this->back('/expenses');
    }

    public function update(int $id): void
    {
        $old = DB::find('expenses', $id) ?? $this->notFound();
        $d = $this->validated();
        DB::update('expenses', $d, $id);
        Audit::log('update', 'expense', $id, ['from' => $old['amount'], 'to' => $d['amount']]);
        $this->flash('success', __('depense_modifiee'));
        $this->back('/expenses');
    }

    public function destroy(int $id): void
    {
        $old = DB::find('expenses', $id) ?? $this->notFound();
        DB::delete('expenses', $id);
        Audit::log('delete', 'expense', $id, ['amount' => $old['amount'], 'category' => $old['category_id']]);
        $this->flash('success', __('depense_supprimee'));
        $this->back('/expenses');
    }

    public function receipt(int $id): void
    {
        $e = DB::one('SELECT e.*, ec.name AS category, u.full_name AS recorded_by_name ' . self::FROM . ' LEFT JOIN users u ON u.id = e.recorded_by WHERE e.id = ? AND e.school_id = ?', [$id, sid()]) ?? $this->notFound();
        $this->view('receipts/receipt', [
            'pageTitle' => __('recu_de_depense'), 'type' => 'expense', 'auto' => false,
            'number' => 'E-' . str_pad((string) $e['id'], 6, '0', STR_PAD_LEFT),
            'party' => [__('categorie') => $e['category']],
            'lines' => [['label' => $e['category'] ?: __('depense'), 'amount' => (float) $e['amount'], 'date' => $e['date'], 'note' => $e['note']]],
            'by' => $e['recorded_by_name'] ?? '', 'backUrl' => url('/expenses'),
        ], 'print');
    }

    public function export(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        Audit::log('export', 'expense');
        Csv::download('expenses', [__('n'), __('date'), __('categorie'), __('montant'), __('remarques')], array_map(
            static fn($r) => [$r['id'], $r['date'], $r['category'], $r['amount'], $r['note']],
            DB::all('SELECT e.*, ec.name AS category ' . self::FROM . " WHERE $w ORDER BY e.date DESC", $p)
        ));
    }
}
