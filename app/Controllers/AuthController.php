<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->view('auth/login', ['pageTitle' => 'تسجيل الدخول',
            'registrationOpen' => \App\Core\Settings::platform('registration_open', '1') === '1',
            'announcement' => \App\Core\Settings::platform('announcement', '')], 'auth');
    }

    public function login(): void
    {
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (trim($username) === '' || $password === '') {
            $this->flash('danger', 'أدخل اسم المستخدم وكلمة المرور.');
            $this->redirect('/login');
        }
        $result = Auth::attempt($username, $password);
        if (!$result['ok']) {
            $this->keepOld(['username' => $username]);
            $this->flash('danger', $result['message']);
            $this->redirect('/login');
        }
        $this->clearOld();
        $intended = Session::get('_intended');
        Session::forget('_intended');
        // نقبل فقط مساراً داخلياً يبدأ بـ / ولا يبدأ بـ // (منع إعادة التوجيه المفتوح)
        if (is_string($intended) && preg_match('#^/(?!/)[^\s\\\\]*$#', $intended)) {
            header('Location: ' . base_path_url() . $intended);
            exit;
        }
        $this->redirect(Auth::isOwner() ? '/platform' : '/');
    }

    public function logout(): void
    {
        Audit::log('logout', 'user', Auth::id());
        Auth::logout();
        Session::start();
        Session::flash('success', 'تم تسجيل الخروج.');
        $this->redirect('/login');
    }
}
