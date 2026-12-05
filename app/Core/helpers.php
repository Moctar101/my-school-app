<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Settings;

/** قراءة قيمة من ملف الإعدادات بصيغة "app.debug" */
function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** تهريب أي نص قبل إخراجه في HTML (الحماية الأساسية من XSS) */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** تحويل مصفوفة إلى JSON آمن للوضع داخل خاصية HTML */
function json_attr($data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
}

/** JSON آمن للوضع داخل <script type="application/json"> */
function json_script($data): string
{
    return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function base_path_url(): string
{
    return rtrim((string) config('app.base_path', ''), '/');
}

/** بناء رابط داخلي مع معاملات اختيارية */
/** رابط كامل (للمشاركة خارج التطبيق، مثل واتساب) */
function full_url(string $path = '/'): string
{
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return (is_https() ? 'https://' : 'http://') . $host . url($path);
}

function url(string $path = '/', array $query = []): string
{
    $url = base_path_url() . '/' . ltrim($path, '/');
    $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

/** رابط ملف ثابت مع رقم نسخة لكسر الكاش عند التحديث */
function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : '1';
    return base_path_url() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    // بعض الاستضافات المجانية تضع SSL على وكيل أمامي
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function is_ajax(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** المستخدم الحالي */
function user(): ?array
{
    return Auth::user();
}

/** هل يملك المستخدم الحالي أحد الأدوار؟ */
function can(array $roles): bool
{
    return Auth::hasRole($roles);
}

function setting(string $key, $default = null)
{
    return Settings::get($key, $default);
}

/** تنسيق المبالغ بالأوقية */
function money($amount, bool $withCurrency = true): string
{
    $n = number_format((float) $amount, 0, '.', ',');
    return $withCurrency ? $n . ' أوقية' : $n;
}

function num($n, int $decimals = 0): string
{
    return number_format((float) $n, $decimals, '.', ',');
}

function month_names(): array
{
    return [1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'];
}

function month_name(int $m): string
{
    return month_names()[$m] ?? '';
}

/** تاريخ مقروء: 12 أكتوبر 2026 */
function date_ar(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $out = (int) date('j', $ts) . ' ' . month_name((int) date('n', $ts)) . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' — ' . date('H:i', $ts);
    }
    return $out;
}

function weekday_ar(string $date): string
{
    $days = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    return $days[(int) date('w', strtotime($date))];
}

function today(): string
{
    return date('Y-m-d');
}

/** قيمة سابقة للنموذج بعد خطأ تحقق */
function old(string $key, $default = '')
{
    $old = Session::get('_old', []);
    return $old[$key] ?? $default;
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(bool $cond): string
{
    return $cond ? ' checked' : '';
}

function gender_label(?string $g): string
{
    return $g === 'female' ? 'أنثى' : 'ذكر';
}

function role_label(int $roleId): string
{
    return [1 => 'مدير', 2 => 'مراقب', 3 => 'محاسب', 4 => 'أستاذ', 9 => 'مالك المنصة'][$roleId] ?? 'غير معروف';
}

function employee_role_label(?string $r): string
{
    return [
        'teacher' => 'مدرس', 'admin' => 'إداري', 'accountant' => 'محاسب',
        'staff' => 'عامل', 'other' => 'أخرى',
    ][$r ?? ''] ?? (string) $r;
}

function current_path(): string
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $base = base_path_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return '/' . trim($path, '/');
}

function nav_active(string $prefix): string
{
    $p = current_path();
    return ($p === $prefix || str_starts_with($p, rtrim($prefix, '/') . '/')) ? ' active' : '';
}

/** الحروف الأولى من الاسم للصورة الرمزية */
function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
    return $first . $second;
}

/** معرّف المدرسة الحالية (0 = لا مدرسة) */
function sid(): int
{
    return \App\Core\Tenant::id();
}

/**
 * رقم واتساب دولي لرقم موريتاني (8 أرقام تبدأ بـ 2 أو 3 أو 4) => 222XXXXXXXX
 * يقبل الصيغ: 46000000 / 222 46 00 00 00 / +22246000000 / 0022246000000
 */
function wa_phone(?string $phone): ?string
{
    $d = preg_replace('/\D+/', '', (string) $phone);
    if (str_starts_with($d, '00')) {
        $d = substr($d, 2);
    }
    if (preg_match('/^(?:222)?([234]\d{7})$/', $d, $m)) {
        return '222' . $m[1];
    }
    return null;
}

/** رابط محادثة واتساب برسالة جاهزة (لا يحتاج أي اشتراك أو مفتاح API) */
function wa_link(?string $phone, string $text): ?string
{
    $p = wa_phone($phone);
    return $p ? 'https://wa.me/' . $p . '?text=' . rawurlencode($text) : null;
}

/** تعبئة قالب رسالة: {student} {guardian} ... */
function fill_template(string $tpl, array $vars): string
{
    $map = [];
    foreach ($vars as $k => $v) {
        $map['{' . $k . '}'] = (string) $v;
    }
    return trim(preg_replace('/[ \t]+/u', ' ', strtr($tpl, $map)));
}

/** اسم شهر الفترة YYYY-MM-01 */
function period_label(string $period, bool $withYear = true): string
{
    return month_name((int) substr($period, 5, 2)) . ($withYear ? ' ' . substr($period, 0, 4) : '');
}

/** شرط التلميذ الحالي (غير المؤرشف) — الاسم المستعار للتلاميذ في الاستعلامات هو s */
const ACTIVE_STUDENT = 's.archived_at IS NULL';

/**
 * ربط التلميذ s بتسجيله السنوي e وقسمه c في سنة (الحالية افتراضياً).
 * التلميذ غير المسجل في تلك السنة لا يظهر (JOIN). المعرّف عدد صحيح من الكود فقط.
 */
function enr_join(?int $yearId = null, string $s = 's'): string
{
    $y = $yearId ?? App\Models\SchoolYear::currentId();
    return 'JOIN enrollments e ON e.student_id = ' . $s . '.id AND e.school_year_id = ' . (int) $y . ' JOIN classes c ON c.id = e.class_id';
}

/** هاتف ولي الأمر الأساسي (لرسائل واتساب) */
function primary_guardian(array $s): array
{
    $two = (int) ($s['primary_guardian'] ?? 1) === 2 && !empty($s['guardian2_phone']);
    return $two ? ['name' => (string) ($s['guardian2_name'] ?? ''), 'phone' => (string) $s['guardian2_phone']]
        : ['name' => (string) ($s['guardian_name'] ?? ''), 'phone' => (string) ($s['guardian_phone'] ?? '')];
}

/** اسم الفصل الدراسي (1/2/3) */
function term_label($term): string
{
    return App\Models\Result::TERMS[(int) $term] ?? '';
}
