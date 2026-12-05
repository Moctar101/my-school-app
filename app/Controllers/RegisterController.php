<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Core\Validator;
use App\Models\Curriculum;

/** تسجيل مدرسة جديدة على المنصة (تُفعَّل فوراً بفترة تجريبية، ويستطيع المالك إيقافها) */
final class RegisterController extends Controller
{
    public function show(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->view('auth/register', ['pageTitle' => 'تسجيل مدرسة', 'open' => Settings::platform('registration_open', '1') === '1'], 'auth');
    }

    public function store(): void
    {
        if (Settings::platform('registration_open', '1') !== '1') {
            $this->notFound();
        }
        // فخ الروبوتات: حقل مخفي يجب أن يبقى فارغاً
        if (!empty($_POST['website'])) {
            $this->redirect('/login');
        }
        $ip = client_ip();
        $recent = (int) DB::value("SELECT COUNT(*) FROM audit_log WHERE action = 'register' AND ip = ? AND created_at >= ?", [$ip, date('Y-m-d H:i:s', time() - 86400)]);
        if ($recent >= 3) {
            $this->flash('danger', 'تم تسجيل عدة مدارس من هذا الجهاز اليوم. تواصل مع إدارة المنصة.');
            $this->redirect('/register');
        }
        [$d, $err] = Validator::make($_POST, [
            'school_name' => 'required|string|min:3|max:150',
            'stage'       => 'required|in:primary,secondary,both',
            'city'        => 'required|string|max:80',
            'phone'       => 'required|phone',
            'full_name'   => 'required|string|min:3|max:150',
            'school_code' => 'required|school_code',
            'username'    => 'required|username',
            'password'    => 'required|string',
        ]);
        if (!$err && (int) DB::value('SELECT COUNT(*) FROM schools WHERE code = ?', [$d['school_code']]) > 0) {
            $err['school_code'] = 'رمز المدرسة مستعمل، اختر غيره.';
        }
        if (!$err && ($p = Auth::passwordProblem((string) $d['password'], (string) $d['username']))) {
            $err['password'] = $p;
        }
        if (!$err && ($d['password'] ?? '') !== ($_POST['password_confirmation'] ?? null)) {
            $err['password'] = 'تأكيد كلمة المرور غير مطابق.';
        }
        if (!$err && empty($_POST['terms'])) {
            $err['terms'] = 'يجب الموافقة على شروط الاستخدام.';
        }
        if ($err) {
            $this->keepOld($_POST);
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/register');
        }

        $schoolId = DB::transaction(static function () use ($d) {
            $schoolId = DB::insert('schools', [
                'code' => $d['school_code'], 'name' => $d['school_name'], 'stage' => $d['stage'], 'city' => $d['city'], 'phone' => $d['phone'],
                // تفعيل فوري بفترة تجريبية (14 يوماً افتراضياً)؛ يبقى للمالك إيقافها من لوحة المنصة
                'status' => 'active', 'activated_at' => date('Y-m-d H:i:s'),
                'trial_ends' => date('Y-m-d', strtotime('+' . self::trialDays() . ' days')), 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $start = (int) date('n') >= 9 ? (int) date('Y') : (int) date('Y') - 1;
            $yearId = DB::insert('school_years', ['school_id' => $schoolId, 'name' => $start . '-' . ($start + 1), 'start_year' => $start]);
            Settings::set('current_year_id', (string) $yearId, $schoolId);
            Settings::set('school_phone', (string) $d['phone'], $schoolId);
            Settings::set('school_address', (string) $d['city'], $schoolId);
            Settings::set('director_name', (string) $d['full_name'], $schoolId);
            Curriculum::seedSchool($schoolId, $d['stage'], $yearId);
            \App\Models\School::seedExpenseCategories($schoolId);
            DB::insert('users', [
                'school_id' => $schoolId, 'username' => $d['username'], 'full_name' => $d['full_name'], 'role_id' => Auth::ADMIN,
                'password_hash' => password_hash((string) $d['password'], PASSWORD_DEFAULT), 'is_active' => 1,
            ]);
            return $schoolId;
        });
        Audit::log('register', 'school', $schoolId, ['name' => $d['school_name'], 'city' => $d['city']], $schoolId);
        $this->clearOld();
        $this->flash('success', 'تم تسجيل «' . $d['school_name'] . '» وتفعيل الحساب: فترة تجريبية مجانية ' . self::trialDays() . ' يوماً. رمز مدرستك: ' . $d['school_code'] . ' — سجّل الدخول الآن.');
        $this->redirect('/login', ['school' => $d['school_code']]);
    }

    /** أيام التجربة من إعداد المنصة (trial_days)، افتراضياً 14 */
    public static function trialDays(): int
    {
        return max(1, (int) Settings::platform('trial_days', 14));
    }
}
