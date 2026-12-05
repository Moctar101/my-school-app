<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Validator;

/**
 * إنشاء حساب مالك المنصة الأول.
 * يعمل فقط إذا: (1) لا يوجد أي مالك بعد، و(2) أُدخل مفتاح الإعداد الموجود في config.php.
 * بعد إنشاء المالك يصبح هذا الرابط 404 نهائياً.
 */
final class SetupController extends Controller
{
    private function guardOpen(): void
    {
        $key = (string) config('app.setup_key', '');
        if ($key === '' || strlen($key) < 12 || (int) DB::value('SELECT COUNT(*) FROM users WHERE role_id = ?', [Auth::OWNER]) > 0) {
            $this->notFound();
        }
    }

    public function show(): void
    {
        $this->guardOpen();
        $this->view('auth/setup', ['pageTitle' => __('creation_du_compte_proprietaire_de_la')], 'auth');
    }

    public function store(): void
    {
        $this->guardOpen();
        if (!hash_equals((string) config('app.setup_key'), (string) ($_POST['setup_key'] ?? ''))) {
            Audit::log('login_failed', 'platform', null, ['setup' => 'bad key'], null);
            usleep(800000);
            $this->flash('danger', __('cle_d_installation_incorrecte'));
            $this->redirect('/setup');
        }
        [$data, $errors] = Validator::make($_POST, [
            'full_name' => 'required|string|max:150',
            'username'  => 'required|username',
            'password'  => 'required|string',
        ]);
        if (!$errors && (int) DB::value('SELECT COUNT(*) FROM users WHERE school_id IS NULL AND username = ?', [$data['username']]) > 0) {
            $errors['username'] = __('nom_d_utilisateur_deja_utilise');
        }
        if (!$errors && ($p = Auth::passwordProblem((string) $data['password'], (string) $data['username']))) {
            $errors['password'] = $p;
        }
        if (!$errors && ($data['password'] ?? '') !== ($_POST['password_confirmation'] ?? null)) {
            $errors['password'] = __('la_confirmation_du_mot_de_passe');
        }
        if ($errors) {
            $this->keepOld($_POST);
            $this->flash('danger', implode("\n", $errors));
            $this->redirect('/setup');
        }
        $id = DB::insert('users', [
            'school_id' => null, 'username' => $data['username'], 'full_name' => $data['full_name'],
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT), 'role_id' => Auth::OWNER, 'is_active' => 1,
        ]);
        Audit::log('create', 'user', $id, ['owner_setup' => true], null);
        $this->clearOld();
        $this->flash('success', __('compte_proprietaire_cree_connectez_vous'));
        $this->redirect('/login');
    }
}
