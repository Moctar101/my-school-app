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
        // رمز المدرسة: من الرابط (/s/najah أو /login?school=najah) أو من آخر دخول على هذا الجهاز
        $code = is_string($_GET['school'] ?? null) ? $_GET['school'] : (string) ($_COOKIE[self::CODE_COOKIE] ?? '');
        $this->loginPage(old('school_code', $code));
    }

    /** رابط الدخول الخاص بالمدرسة: /s/najah — يملأ الرمز ويحفظه على الجهاز */
    public function schoolLink(string $code): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        if (!self::school($code)) {
            $this->flash('warning', 'رابط الدخول غير صحيح: لا توجد مدرسة بالرمز «' . $code . '». تأكد من الرابط مع مدير المدرسة.');
            $this->redirect('/login');
        }
        self::rememberCode($code);
        $this->loginPage($code);
    }

    private function loginPage(string $code): void
    {
        $code = preg_match('/^[a-z0-9-]{2,20}$/', mb_strtolower($code)) ? mb_strtolower($code) : '';
        $school = $code !== '' ? self::school($code) : null;
        $this->view('auth/login', ['pageTitle' => 'تسجيل الدخول', 'schoolCode' => $code, 'school' => $school,
            'registrationOpen' => \App\Core\Settings::platform('registration_open', '1') === '1',
            'announcement' => \App\Core\Settings::platform('announcement', '')], 'auth');
    }

    /** @return array{id:int,code:string,name:string}|null */
    private static function school(string $code): ?array
    {
        $r = DB::one("SELECT id, code, name FROM schools WHERE code = ? AND status <> 'pending'", [$code]);
        return $r ? ['id' => (int) $r['id'], 'code' => (string) $r['code'], 'name' => (string) $r['name']] : null;
    }

    private static function rememberCode(string $code): void
    {
        setcookie(self::CODE_COOKIE, mb_strtolower($code), ['expires' => time() + 86400 * 365, 'path' => base_path_url() . '/',
            'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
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
            self::rememberCode($code);
        }
        // «تذكرني» 30 يوماً (اختياري، لا يُتاح لمالك المنصة)
        if (($_POST['remember'] ?? '') === '1' && !Auth::isOwner()) {
            Auth::remember((int) Auth::id());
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
        Auth::forgetDevice();
        Auth::logout();
        Session::start();
        Session::flash('success', 'تم تسجيل الخروج.');
        $this->redirect('/login');
    }
}
