<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Validator;

/**
 * الموظفون. المراقب يدير البيانات العامة فقط،
 * أما الراتب فلا يراه ولا يعدّله إلا المدير.
 */
final class EmployeeController extends Controller
{
    public const ROLES = ['teacher', 'admin', 'accountant', 'staff', 'other'];

    /** الحالة المعروضة مشتقة من الأرشفة: active = يعمل، inactive = مؤرشف */
    public const COLS = "*, CASE WHEN archived_at IS NULL THEN 'active' ELSE 'inactive' END AS status";

    public function index(): void
    {
        $status = in_array($this->query('status'), ['active', 'inactive'], true) ? $this->query('status') : '';
        $role = in_array($this->query('role'), self::ROLES, true) ? $this->query('role') : '';
        $w = ['school_id = ?'];
        $p = [sid()];
        if ($status) {
            $w[] = $status === 'active' ? 'archived_at IS NULL' : 'archived_at IS NOT NULL';
        }
        if ($role) {
            $w[] = 'role = ?';
            $p[] = $role;
        }
        $rows = DB::all('SELECT ' . self::COLS . ' FROM employees WHERE ' . implode(' AND ', $w) . ' ORDER BY archived_at IS NOT NULL, full_name', $p);
        $this->view('employees/index', [
            'pageTitle' => __('personnel'), 'rows' => $rows, 'status' => $status, 'role' => $role,
            'showSalary' => can([Auth::ADMIN]),
            'monthlyTotal' => array_sum(array_map(static fn($e) => $e['status'] === 'active' && $e['salary_type'] === 'monthly' ? (float) $e['salary_amount'] : 0, $rows)),
        ]);
    }

    private function validated(): array
    {
        $rules = [
            'full_name' => 'required|string|min:3|max:150',
            'phone'     => 'nullable|phone',
            'role'      => 'required|in:' . implode(',', self::ROLES),
            'level'     => 'nullable|string|max:50',
            'specialty' => 'nullable|string|max:100',
            'status'    => 'required|in:active,inactive',
            'hire_date' => 'nullable|date',
        ];
        if (can([Auth::ADMIN])) {
            $rules['salary_type'] = 'required|in:monthly,hourly';
            $rules['salary_amount'] = 'required|numeric|min:0|max:100000000';
        }
        [$d, $err] = Validator::make($_POST, $rules);
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/employees');
        }
        if ($d['role'] !== 'teacher') {
            $d['level'] = null;
            $d['specialty'] = null;
        }
        // «غير نشط» = مؤرشف (يبقى بسجله ورواتبه، ولا يظهر في الغياب والرواتب الجديدة)
        $d['archived'] = $d['status'] === 'inactive';
        unset($d['status']);
        return $d;
    }

    public function store(): void
    {
        $d = $this->validated();
        $d += ['salary_type' => 'monthly', 'salary_amount' => 0];
        $d['archived_at'] = $d['archived'] ? date('Y-m-d H:i:s') : null;
        unset($d['archived']);
        $id = DB::insert('employees', $d + ['created_by' => Auth::id()]);
        Audit::log('create', 'employee', $id, ['name' => $d['full_name']]);
        $this->flash('success', __('employe_ajoute'));
        $this->back('/employees');
    }

    public function update(int $id): void
    {
        $old = DB::find('employees', $id) ?? $this->notFound();
        $d = $this->validated();
        $d['archived_at'] = $d['archived'] ? ($old['archived_at'] ?: date('Y-m-d H:i:s')) : null;
        unset($d['archived']);
        DB::update('employees', $d, $id);
        if ($d['archived_at'] !== null) {
            // موظف مؤرشف لا يدخل: حسابه (إن كان أستاذاً) يُعطَّل
            DB::run('UPDATE users SET is_active = 0 WHERE employee_id = ? AND school_id = ?', [$id, sid()]);
        }
        Audit::log('update', 'employee', $id, ['name' => $d['full_name']]);
        $this->flash('success', __('donnees_de_l_employe_enregistrees'));
        $this->back('/employees');
    }

    public function destroy(int $id): void
    {
        $e = DB::find('employees', $id) ?? $this->notFound();
        // حذف نهائي: بعد الأرشفة بالمدة المحددة في الإعدادات، ولمن لا رواتب له (القاعدة تمنع ذلك أيضاً)
        $days = \App\Models\Student::purgeAfterDays();
        if (empty($e['archived_at']) || strtotime((string) $e['archived_at'] . " +$days days") > time()) {
            $this->flash('warning', __('la_suppression_definitive_n_est_possible') . $days . __('jours_au_moins_mettez_le_d'));
            $this->back('/employees');
        }
        if ((int) DB::value('SELECT COUNT(*) FROM salaries WHERE employee_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('warning', __('cet_employe_a_des_salaires_enregistres'));
            $this->back('/employees');
        }
        // غيابه وإسناداته وحسابه تُحذف معه تلقائياً (ON DELETE CASCADE)
        DB::delete('employees', $id);
        Audit::log('delete', 'employee', $id, ['name' => $e['full_name']]);
        $this->flash('success', __('employe_supprime'));
        $this->back('/employees');
    }

    public function export(): void
    {
        Audit::log('export', 'employee');
        Csv::download('employees', [__('n'), __('nom'), __('telephone'), __('fonction'), __('niveau'), __('specialite'), __('type_de_salaire'), __('salaire'), __('statut'), __('date_d_embauche')], array_map(
            static fn($e) => [$e['id'], $e['full_name'], $e['phone'], employee_role_label($e['role']), $e['level'], $e['specialty'],
                $e['salary_type'] === 'hourly' ? __('a_l_heure') : __('mensuel'), $e['salary_amount'], $e['status'] === 'active' ? __('actif') : __('inactif'), $e['hire_date']],
            DB::all('SELECT ' . self::COLS . ' FROM employees WHERE school_id = ? ORDER BY full_name', [sid()])
        ));
    }
}
