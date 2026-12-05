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
    private const CODE_COOKIE = 'school_code';

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        // رمز المدرسة: من الرابط (/login?school=najah يرسله المدير لموظفيه) أو من آخر دخول على هذا الجهاز
        $code = is_string($_GET['school'] ?? null) ? $_GET['school'] : (string) ($_COOKIE[self::CODE_COOKIE] ?? '');
        $code = preg_match('/^[a-z0-9-]{2,20}$/', mb_strtolower($code)) ? mb_strtolower($code) : '';
        $this->view('auth/login', ['pageTitle' => 'تسجيل الدخول', 'schoolCode' => old('school_code', $code),
            'registrationOpen' => \App\Core\Settings::platform('registration_open', '1') === '1',
            'announcement' => \App\Core\Settings::platform('announcement', '')], 'auth');
    }

    public function login(): void
    {
        $code = is_string($_POST['school_code'] ?? null) ? trim($_POST['school_code']) : '';
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (trim($username) === '' || $password === '') {
            $this->flash('danger', 'أدخل اسم المستخدم وكلمة المرور.');
            $this->redirect('/login');
        }
        $result = Auth::attempt($code, $username, $password);
        if (!$result['ok']) {
            $this->keepOld(['username' => $username, 'school_code' => $code]);
            $this->flash('danger', $result['message']);
            $this->redirect('/login');
        }
        $this->clearOld();
        // تذكّر رمز المدرسة على هذا الجهاز: في المرة القادمة يكفي اسم المستخدم وكلمة المرور
        if ($code !== '') {
            setcookie(self::CODE_COOKIE, mb_strtolower($code), ['expires' => time() + 86400 * 365, 'path' => base_path_url() . '/',
                'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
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
