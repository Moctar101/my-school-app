<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Validator;

/** حسابات مستخدمي المدرسة الحالية فقط */
final class UserController extends Controller
{
    public function index(): void
    {
        $this->view('users/index', [
            'pageTitle' => __('utilisateurs'),
            'users' => DB::all('SELECT u.id, u.username, u.full_name, u.role_id, u.employee_id, u.is_active, u.last_login_at, u.created_at, e.full_name AS employee_name
                                FROM users u LEFT JOIN employees e ON e.id = u.employee_id
                                WHERE u.school_id = ? ORDER BY u.role_id, u.full_name', [sid()]),
            'teachers' => \App\Models\Teacher::staff(),
        ]);
    }

    private function findUser(int $id): array
    {
        return DB::one('SELECT * FROM users WHERE id = ? AND school_id = ?', [$id, sid()]) ?? $this->notFound();
    }

    private function activeAdmins(int $exceptId = 0): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM users WHERE school_id = ? AND role_id = 1 AND is_active = 1 AND id <> ?', [sid(), $exceptId]);
    }

    private function usernameTaken(string $username, int $exceptId = 0): bool
    {
        // اسم المستخدم فريد داخل المدرسة فقط (الدخول برمز المدرسة + اسم المستخدم)
        return (int) DB::value('SELECT COUNT(*) FROM users WHERE school_id = ? AND username = ? AND id <> ?', [sid(), $username, $exceptId]) > 0;
    }

    /**
     * حساب الأستاذ مرتبط بملفه في الموظفين (مدرس غير مؤرشف، وحساب واحد لكل ملف).
     * @return array{0:?int,1:?string} [employee_id، رسالة الخطأ]
     */
    private function employeeFor(int $roleId, int $exceptUserId = 0): array
    {
        if ($roleId !== Auth::TEACHER) {
            return [null, null];
        }
        $emp = (int) ($_POST['employee_id'] ?? 0);
        $ok = $emp && in_array($emp, array_map('intval', array_column(\App\Models\Teacher::staff(), 'id')), true);
        if (!$ok) {
            return [null, __('choisissez_la_fiche_de_l_enseignant')];
        }
        if ((int) DB::value('SELECT COUNT(*) FROM users WHERE employee_id = ? AND id <> ?', [$emp, $exceptUserId]) > 0) {
            return [null, __('cet_enseignant_a_deja_un_compte')];
        }
        return [$emp, null];
    }

    public function store(): void
    {
        [$d, $err] = Validator::make($_POST, [
            'username'  => 'required|username',
            'full_name' => 'required|string|max:150',
            'role_id'   => 'required|in:1,2,3,4',
            'password'  => 'required|string',
        ]);
        if (!$err && $this->usernameTaken((string) $d['username'])) {
            $err['username'] = __('nom_d_utilisateur_deja_utilise_choisisse');
        }
        if (!$err && ($p = Auth::passwordProblem((string) $d['password'], (string) $d['username']))) {
            $err['password'] = $p;
        }
        $emp = null;
        if (!$err) {
            [$emp, $e] = $this->employeeFor((int) $d['role_id']);
            if ($e) {
                $err['employee_id'] = $e;
            }
        }
        if ($err) {
            $this->keepOld($_POST);
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/users');
        }
        $id = DB::insert('users', [
            'school_id' => sid(), 'username' => $d['username'], 'full_name' => $d['full_name'], 'role_id' => (int) $d['role_id'],
            'password_hash' => password_hash((string) $d['password'], PASSWORD_DEFAULT), 'is_active' => 1, 'employee_id' => $emp,
        ]);
        Audit::log('create', 'user', $id, ['username' => $d['username'], 'role' => $d['role_id']]);
        $this->clearOld();
        $this->flash('success', __('compte_cree') . $d['username'] . '».');
        $this->redirect('/users');
    }

    public function update(int $id): void
    {
        $u = $this->findUser($id);
        [$d, $err] = Validator::make($_POST, [
            'username'  => 'required|username',
            'full_name' => 'required|string|max:150',
            'role_id'   => 'required|in:1,2,3,4',
            'password'  => 'nullable|string',
        ]);
        $active = !empty($_POST['is_active']) ? 1 : 0;
        if (!$err && $this->usernameTaken((string) $d['username'], $id)) {
            $err['username'] = __('nom_d_utilisateur_deja_utilise_choisisse');
        }
        if (!$err && (int) $u['role_id'] === 1 && ((int) $d['role_id'] !== 1 || !$active) && $this->activeAdmins($id) === 0) {
            $err['role_id'] = __('impossible_de_changer_le_role_ou');
        }
        if (!$err && $id === Auth::id() && !$active) {
            $err['is_active'] = __('vous_ne_pouvez_pas_desactiver_votre');
        }
        if (!$err && !empty($d['password']) && ($p = Auth::passwordProblem((string) $d['password'], (string) $d['username']))) {
            $err['password'] = $p;
        }
        $emp = null;
        if (!$err) {
            [$emp, $e] = $this->employeeFor((int) $d['role_id'], $id);
            if ($e) {
                $err['employee_id'] = $e;
            }
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/users');
        }
        $sets = ['username' => $d['username'], 'full_name' => $d['full_name'], 'role_id' => (int) $d['role_id'], 'is_active' => $active, 'employee_id' => $emp];
        if (!empty($d['password'])) {
            $sets['password_hash'] = password_hash((string) $d['password'], PASSWORD_DEFAULT);
        }
        $cols = implode(', ', array_map(static fn($k) => "`$k` = ?", array_keys($sets)));
        DB::run("UPDATE users SET $cols WHERE id = ? AND school_id = ?", [...array_values($sets), $id, sid()]);
        if (!empty($d['password']) || !$active) {
            Auth::forgetUser($id); // كلمة مرور جديدة أو تعطيل ⇒ يُلغى «تذكرني» على كل أجهزته
        }
        Audit::log('update', 'user', $id, ['username' => $d['username'], 'role' => $d['role_id'], 'active' => $active, 'password_reset' => !empty($d['password'])]);
        $this->flash('success', __('compte_enregistre'));
        $this->redirect('/users');
    }

    public function destroy(int $id): void
    {
        $u = $this->findUser($id);
        if ($id === Auth::id()) {
            $this->flash('danger', __('vous_ne_pouvez_pas_supprimer_votre'));
            $this->redirect('/users');
        }
        if ((int) $u['role_id'] === 1 && $this->activeAdmins($id) === 0) {
            $this->flash('danger', __('impossible_de_supprimer_le_dernier_direc'));
            $this->redirect('/users');
        }
        DB::run('DELETE FROM users WHERE id = ? AND school_id = ?', [$id, sid()]);
        Audit::log('delete', 'user', $id, ['username' => $u['username']]);
        $this->flash('success', __('compte_supprime'));
        $this->redirect('/users');
    }
}
