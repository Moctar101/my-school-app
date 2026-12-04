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

    public function index(): void
    {
        $status = in_array($this->query('status'), ['active', 'inactive'], true) ? $this->query('status') : '';
        $role = in_array($this->query('role'), self::ROLES, true) ? $this->query('role') : '';
        $w = ['school_id = ?'];
        $p = [sid()];
        if ($status) {
            $w[] = 'status = ?';
            $p[] = $status;
        }
        if ($role) {
            $w[] = 'role = ?';
            $p[] = $role;
        }
        $rows = DB::all('SELECT * FROM employees WHERE ' . implode(' AND ', $w) . ' ORDER BY status, full_name', $p);
        $this->view('employees/index', [
            'pageTitle' => 'الموظفون', 'rows' => $rows, 'status' => $status, 'role' => $role,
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
        return $d;
    }

    public function store(): void
    {
        $d = $this->validated();
        $d += ['salary_type' => 'monthly', 'salary_amount' => 0];
        $id = DB::insert('employees', $d + ['created_by' => Auth::id()]);
        Audit::log('create', 'employee', $id, ['name' => $d['full_name']]);
        $this->flash('success', 'تمت إضافة الموظف.');
        $this->back('/employees');
    }

    public function update(int $id): void
    {
        DB::find('employees', $id) ?? $this->notFound();
        $d = $this->validated();
        DB::update('employees', $d, $id);
        Audit::log('update', 'employee', $id, ['name' => $d['full_name']]);
        $this->flash('success', 'تم حفظ بيانات الموظف.');
        $this->back('/employees');
    }

    public function destroy(int $id): void
    {
        $e = DB::find('employees', $id) ?? $this->notFound();
        if ((int) DB::value('SELECT COUNT(*) FROM salaries WHERE employee_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('warning', 'لهذا الموظف رواتب مسجلة؛ غيّر حالته إلى «غير نشط» بدلاً من الحذف.');
            $this->back('/employees');
        }
        DB::transaction(static function () use ($id) {
            DB::run('DELETE FROM staff_attendance WHERE employee_id = ? AND school_id = ?', [$id, sid()]);
            DB::delete('employees', $id);
        });
        Audit::log('delete', 'employee', $id, ['name' => $e['full_name']]);
        $this->flash('success', 'تم حذف الموظف.');
        $this->back('/employees');
    }

    public function export(): void
    {
        Audit::log('export', 'employee');
        Csv::download('employees', ['الرقم', 'الاسم', 'الهاتف', 'الوظيفة', 'المستوى', 'التخصص', 'نوع الراتب', 'الراتب', 'الحالة', 'تاريخ التوظيف'], array_map(
            static fn($e) => [$e['id'], $e['full_name'], $e['phone'], employee_role_label($e['role']), $e['level'], $e['specialty'],
                $e['salary_type'] === 'hourly' ? 'بالساعة' : 'شهري', $e['salary_amount'], $e['status'] === 'active' ? 'نشط' : 'غير نشط', $e['hire_date']],
            DB::all('SELECT * FROM employees WHERE school_id = ? ORDER BY full_name', [sid()])
        ));
    }
}
