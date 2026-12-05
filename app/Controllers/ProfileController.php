<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Session;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $u = Auth::user();
        $logins = DB::all(
            "SELECT ip, created_at, action FROM audit_log WHERE user_id = ? AND action IN ('login','login_failed')
             ORDER BY id DESC LIMIT 8",
            [$u['id']]
        );
        $this->view('profile/show', ['pageTitle' => 'حسابي', 'logins' => $logins]);
    }

    public function password(): void
    {
        $u = Auth::user();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $hash = (string) DB::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);

        if (!password_verify($current, $hash)) {
            $this->flash('danger', 'كلمة المرور الحالية غير صحيحة.');
            $this->redirect('/profile');
        }
        if ($problem = Auth::passwordProblem($new, $u['username'])) {
            $this->flash('danger', $problem);
            $this->redirect('/profile');
        }
        if ($new !== $confirm) {
            $this->flash('danger', 'تأكيد كلمة المرور غير مطابق.');
            $this->redirect('/profile');
        }
        DB::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], $u['id']);
        Audit::log('password_change', 'user', $u['id']);
        Session::regenerate();
        Csrf::rotate();
        $this->flash('success', 'تم تغيير كلمة المرور.');
        $this->redirect('/profile');
    }
}
