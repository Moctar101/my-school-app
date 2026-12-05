<?php
declare(strict_types=1);

namespace App\Core;

/**
 * المصادقة:
 *  - حماية من التخمين (5 محاولات فاشلة للحساب أو 20 من نفس العنوان خلال 15 دقيقة)
 *  - تجديد معرف الجلسة عند الدخول، انتهاء الجلسة بعد الخمول، ربطها بالمتصفح
 *  - إعادة تحميل المستخدم من القاعدة في كل طلب (التعطيل وتغيير الدور يسريان فوراً)
 * الأدوار: 1 مدير مدرسة، 2 مراقب، 3 محاسب، 4 أستاذ، 9 مالك المنصة.
 *
 * الدخول = رمز المدرسة + اسم المستخدم + كلمة المرور (اسم المستخدم فريد داخل المدرسة فقط).
 * مالك المنصة يدخل برمز مدرسة فارغ.
 */
final class Auth
{
    public const ADMIN = 1;
    public const OBSERVER = 2;
    public const ACCOUNTANT = 3;
    public const TEACHER = 4;
    public const OWNER = 9;

    private const MAX_USER_FAILS = 5;
    private const MAX_IP_FAILS = 50;  // مرتفع لأن تلاميذ المدرسة كثيراً ما يشتركون في عنوان IP واحد (شبكة الهاتف أو Wi-Fi المدرسة)
    private const WINDOW_MINUTES = 15;
    private const DUMMY_HASH = '$2y$10$NBsLRKgprMs02HAT7qgde.qNMfDFjzOqMV60wbpskv4gz3Xgf.Su6';

    private static ?array $user = null;
    private static bool $loaded = false;

    /** @return array{ok:bool,message?:string} */
    public static function attempt(string $code, string $username, string $password): array
    {
        $code = mb_strtolower(mb_substr(trim($code), 0, 20));
        $username = mb_substr(trim($username), 0, 100);
        $key = self::attemptKey($code, $username);
        $ip = client_ip();
        if (self::tooManyAttempts($key, $ip)) {
            Audit::log('login_blocked', 'user', null, ['username' => $key]);
            return ['ok' => false, 'message' => 'محاولات كثيرة غير ناجحة. أعد المحاولة بعد ' . self::WINDOW_MINUTES . ' دقيقة.'];
        }

        $row = self::lookup($code, $username);
        // نتحقق دائماً من بصمة حتى لو لم يوجد الحساب، حتى لا يكشف زمن الاستجابة وجوده
        $valid = password_verify($password, $row['password_hash'] ?? self::DUMMY_HASH) && $row !== null;
        $active = $row !== null && (int) ($row['is_active'] ?? 1) === 1;

        self::recordAttempt($key, $ip, $valid && $active);

        if (!$valid) {
            usleep(random_int(200000, 500000));
            Audit::log('login_failed', 'user', $row ? (int) $row['id'] : null, ['username' => $key], $row['school_id'] ?? null);
            return ['ok' => false, 'message' => 'رمز المدرسة أو اسم المستخدم أو كلمة المرور غير صحيحة.'];
        }
        if (!$active) {
            return ['ok' => false, 'message' => 'هذا الحساب معطّل. تواصل مع مدير المدرسة.'];
        }

        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
        }
        DB::run('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $row['id']]);

        Session::regenerate();
        Csrf::rotate();
        unset($_SESSION['impersonate']);
        $_SESSION['auth'] = ['id' => (int) $row['id'], 'login_at' => time(), 'last_seen' => time(), 'fp' => self::fingerprint()];
        self::$user = null;
        self::$loaded = false;
        Tenant::reset();
        Audit::log('login', 'user', (int) $row['id'], [], $row['school_id'] ?? null);

        if (random_int(1, 50) === 1) {
            DB::run('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 30)]);
        }
        return ['ok' => true];
    }

    /** الحساب برمز المدرسة واسم المستخدم (رمز فارغ = مالك المنصة) */
    public static function lookup(string $code, string $username): ?array
    {
        if ($code === '') {
            return DB::one('SELECT * FROM users WHERE school_id IS NULL AND username = ? AND role_id = ? LIMIT 1', [$username, self::OWNER]);
        }
        return DB::one('SELECT u.* FROM users u JOIN schools sc ON sc.id = u.school_id WHERE sc.code = ? AND u.username = ? LIMIT 1', [$code, $username]);
    }

    public static function attemptKey(string $code, string $username): string
    {
        return mb_substr(($code === '' ? '' : $code . '/') . $username, 0, 130);
    }

    public static function tooManyAttempts(string $username, string $ip): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        $userFails = (int) DB::value('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND success = 0 AND attempted_at >= ?', [$username, $since]);
        $ipFails = (int) DB::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND attempted_at >= ?', [$ip, $since]);
        return $userFails >= self::MAX_USER_FAILS || $ipFails >= self::MAX_IP_FAILS;
    }

    public static function recordAttempt(string $username, string $ip, bool $ok): void
    {
        DB::insert('login_attempts', ['username' => $username, 'ip' => $ip, 'success' => $ok ? 1 : 0, 'attempted_at' => date('Y-m-d H:i:s')]);
    }

    private static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    /** المستخدم كما هو في القاعدة (دون تعديل الدور) */
    public static function rawUser(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $s = $_SESSION['auth'] ?? null;
        $idle = (int) config('app.idle_timeout_minutes', 30) * 60;
        $max = (int) config('app.session_lifetime_hours', 10) * 3600;
        $now = time();
        if (is_array($s) && !empty($s['id']) && (($now - (int) $s['last_seen']) > $idle || ($now - (int) $s['login_at']) > $max
            || !hash_equals((string) $s['fp'], self::fingerprint()))) {
            self::logout();
            Session::start();
            self::$loaded = true;
            if (!self::fromRemember()) {
                Session::flash('warning', 'انتهت الجلسة لأسباب أمنية. سجّل الدخول من جديد.');
                return null;
            }
            $s = $_SESSION['auth'];
        } elseif (!is_array($s) || empty($s['id'])) {
            if (!self::fromRemember()) {
                return null;
            }
            $s = $_SESSION['auth'];
        }
        $row = DB::one('SELECT id, username, full_name, role_id, school_id, employee_id, is_active, is_tester FROM users WHERE id = ?', [(int) $s['id']]);
        if (!$row || (int) $row['is_active'] !== 1) {
            self::logout();
            return null;
        }
        $_SESSION['auth']['last_seen'] = $now;
        $row['id'] = (int) $row['id'];
        $row['role_id'] = (int) $row['role_id'];
        $row['school_id'] = $row['school_id'] === null ? null : (int) $row['school_id'];
        $row['employee_id'] = $row['employee_id'] === null ? null : (int) $row['employee_id'];
        self::$user = $row;
        return $row;
    }

    /**
     * المستخدم مع "الدور الفعّال": مالك المنصة داخل مدرسة (دعم فني) يُعامل كمدير لها.
     */
    public static function user(): ?array
    {
        $u = self::rawUser();
        if ($u && $u['role_id'] === self::OWNER && !empty($_SESSION['impersonate'])) {
            $u['role_id'] = self::ADMIN;
            $u['school_id'] = (int) $_SESSION['impersonate'];
        }
        return $u;
    }

    public static function id(): ?int
    {
        return self::rawUser()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::rawUser() !== null;
    }

    public static function isOwner(): bool
    {
        $u = self::rawUser();
        return $u !== null && $u['role_id'] === self::OWNER;
    }

    public static function hasRole(array $roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role_id'], $roles, true);
    }

    // ------------------------------------------------------------------
    // «تذكرني» 30 يوماً: كعكة selector.validator، وفي القاعدة sha256(validator) وبصمة المتصفح.
    // لا تُستعمل لمالك المنصة. تُلغى من «حسابي» أو بالخروج أو بتغيير كلمة المرور.

    public const REMEMBER_COOKIE = 'remember';
    public const REMEMBER_DAYS = 30;

    public static function remember(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        DB::insert('remember_tokens', [
            'user_id' => $userId, 'selector' => $selector, 'token_hash' => hash('sha256', $validator),
            'device' => self::deviceLabel((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 'ua_hash' => self::fingerprint(),
            'created_at' => date('Y-m-d H:i:s'), 'expires_at' => date('Y-m-d H:i:s', time() + 86400 * self::REMEMBER_DAYS),
        ]);
        self::setRememberCookie($selector . '.' . $validator, time() + 86400 * self::REMEMBER_DAYS);
        $_SESSION['auth']['remember'] = $selector;
    }

    private static function setRememberCookie(string $value, int $expires): void
    {
        $_COOKIE[self::REMEMBER_COOKIE] = $value;
        if ($value === '') {
            unset($_COOKIE[self::REMEMBER_COOKIE]);
        }
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => base_path_url() . '/',
                'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    /** @return array{0:string,1:string}|null */
    private static function rememberCookie(): ?array
    {
        $c = $_COOKIE[self::REMEMBER_COOKIE] ?? null;
        if (!is_string($c) || !preg_match('/^([a-f0-9]{24})\.([a-f0-9]{64})$/', $c, $m)) {
            return null;
        }
        return [$m[1], $m[2]];
    }

    /** دخول صامت من كعكة «تذكرني» عند غياب الجلسة أو انتهائها */
    private static function fromRemember(): bool
    {
        $c = self::rememberCookie();
        if (!$c || PHP_SAPI === 'cli') {
            return false;
        }
        [$selector, $validator] = $c;
        $t = DB::one('SELECT * FROM remember_tokens WHERE selector = ?', [$selector]);
        $ok = $t && $t['expires_at'] > date('Y-m-d H:i:s')
            && hash_equals((string) $t['token_hash'], hash('sha256', $validator))
            && hash_equals((string) $t['ua_hash'], self::fingerprint());
        $u = $ok ? DB::one('SELECT id, role_id, school_id, is_active FROM users WHERE id = ?', [(int) $t['user_id']]) : null;
        if (!$u || (int) $u['is_active'] !== 1 || (int) $u['role_id'] === self::OWNER) {
            if ($t) {
                DB::run('DELETE FROM remember_tokens WHERE id = ?', [(int) $t['id']]);
            }
            self::setRememberCookie('', time() - 3600);
            return false;
        }
        Session::regenerate();
        Csrf::rotate();
        $_SESSION['auth'] = ['id' => (int) $u['id'], 'login_at' => time(), 'last_seen' => time(), 'fp' => self::fingerprint(), 'remember' => $selector];
        DB::run('UPDATE remember_tokens SET last_used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $t['id']]);
        DB::run('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $u['id']]);
        Audit::log('login_remember', 'user', (int) $u['id'], ['device' => $t['device']], $u['school_id'] === null ? null : (int) $u['school_id']);
        self::$user = null;
        Tenant::reset();
        return true;
    }

    /** selector الجهاز الحالي إن كان دخوله بـ«تذكرني» */
    public static function currentDevice(): ?string
    {
        return self::rememberCookie()[0] ?? null;
    }

    /** إلغاء «تذكرني» على هذا الجهاز (عند الخروج) */
    public static function forgetDevice(): void
    {
        if ($c = self::rememberCookie()) {
            DB::run('DELETE FROM remember_tokens WHERE selector = ?', [$c[0]]);
        }
        if (isset($_COOKIE[self::REMEMBER_COOKIE])) {
            self::setRememberCookie('', time() - 3600);
        }
    }

    /** إلغاء «تذكرني» لمستخدم على كل أجهزته، عدا جهاز واحد اختيارياً */
    public static function forgetUser(int $userId, ?string $exceptSelector = null): int
    {
        return DB::run('DELETE FROM remember_tokens WHERE user_id = ? AND selector <> ?', [$userId, (string) $exceptSelector])->rowCount();
    }

    /** وصف قصير للجهاز من User-Agent: «Android · Chrome» */
    public static function deviceLabel(string $ua): string
    {
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/', $ua) => 'iPhone',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => '?',
        };
        $br = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung',
            str_contains($ua, 'Edg') => 'Edge',
            str_contains($ua, 'OPR') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => '',
        };
        return mb_substr(trim($os . ($br !== '' ? ' · ' . $br : '')), 0, 120);
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$loaded = true;
        Tenant::reset();
        Session::destroy();
    }

    public static function passwordProblem(string $password, string $username = ''): ?string
    {
        if (mb_strlen($password) < 8) {
            return 'كلمة المرور يجب ألا تقل عن 8 أحرف.';
        }
        if (mb_strlen($password) > 128) {
            return 'كلمة المرور طويلة جداً.';
        }
        if (!preg_match('/\d/', $password) || !preg_match('/\D/', $password)) {
            return 'كلمة المرور يجب أن تحتوي على أرقام وحروف معاً.';
        }
        if ($username !== '' && mb_stripos($password, $username) !== false) {
            return 'كلمة المرور يجب ألا تحتوي اسم المستخدم.';
        }
        $weak = ['12345678', 'password', 'password1', 'azerty123', 'qwerty123', '123456789', 'admin123'];
        if (in_array(mb_strtolower($password), $weak, true)) {
            return 'كلمة المرور شائعة جداً، اختر غيرها.';
        }
        return null;
    }
}
