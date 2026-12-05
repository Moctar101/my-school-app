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

/** ترجمة: __("key") أو __("key", ['n' => 3]) لنص فيه {n} */
function __(string $key, array $vars = []): string
{
    return \App\Core\Lang::get($key, $vars);
}

/** اسم الفترة/الحصة المخزّنة برمز: day · am · pm · s1..s8 */
function period_name(string $code): string
{
    if (preg_match('/^s(\d{1,2})$/', $code, $m)) {
        return __('period.session', ['n' => $m[1]]);
    }
    return in_array($code, ['day', 'am', 'pm'], true) ? __('period.' . $code) : $code;
}

/** رمز الفترة من نص قديم (قبل الإصدار 12): «اليوم كاملاً» ⇒ day، «الحصة 3» ⇒ s3 */
function period_code(string $legacy): string
{
    $map = ['اليوم كاملاً' => 'day', 'الفترة الصباحية' => 'am', 'الفترة المسائية' => 'pm']; // i18n-data: نص قديم مخزّن
    if (isset($map[$legacy])) {
        return $map[$legacy];
    }
    return preg_match('/^الحصة\s*(\d{1,2})$/u', $legacy, $m) // i18n-data
        ? 's' . $m[1] : $legacy;
}

function locale(): string
{
    return \App\Core\Lang::locale();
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
    $n = num($amount);
    return $withCurrency ? $n . __('mru') : $n;
}

/** الأرقام حسب اللغة: 1,234.5 بالعربية و 1 234,5 بالفرنسية (فاصل آلاف ضيّق غير منكسر) */
function num($n, int $decimals = 0): string
{
    return locale() === 'fr'
        ? number_format((float) $n, $decimals, ',', "\u{202F}")
        : number_format((float) $n, $decimals, '.', ',');
}

function month_names(): array
{
    return [1 => __('janvier'), 2 => __('fevrier'), 3 => __('mars'), 4 => __('avril'), 5 => __('mai'), 6 => __('juin'),
        7 => __('juillet'), 8 => __('aout'), 9 => __('septembre'), 10 => __('octobre'), 11 => __('novembre'), 12 => __('decembre')];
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
    $days = [__('dimanche'), __('lundi'), __('mardi'), __('mercredi'), __('jeudi'), __('vendredi'), __('samedi')];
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
    return $g === 'female' ? __('feminin') : __('masculin');
}

function role_label(int $roleId): string
{
    return [1 => __('directeur'), 2 => __('surveillant'), 3 => __('comptable'), 4 => __('enseignant'), 9 => __('proprietaire_de_la_plateforme')][$roleId] ?? __('inconnu');
}

function employee_role_label(?string $r): string
{
    return [
        'teacher' => __('enseignant_2'), 'admin' => __('administratif'), 'accountant' => __('comptable'),
        'staff' => __('agent'), 'other' => __('autres'),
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
    return App\Models\Result::terms()[(int) $term] ?? '';
}

/** اسم تصنيف مصاريف للعرض: التصنيفات الافتراضية (أُنشئت بلغة المدير) تُعرض بلغة المستخدم، وما أضافه المدير كما هو */
function expense_cat(?string $name): string
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (\App\Models\School::EXPENSE_CATEGORIES as $k) {
            foreach (array_keys(\App\Core\Lang::LOCALES) as $l) {
                $map[\App\Core\Lang::get($k, [], $l)] = $k;
            }
        }
    }
    $name = (string) $name;
    return isset($map[$name]) ? __($map[$name]) : $name;
}

/** اسم المادة بلغة الواجهة (أو لغة الكشف): الفرنسي إن وُجد، وإلا العربي */
function subject_name(?array $s, ?string $locale = null): string
{
    if (!$s) {
        return '';
    }
    if (($locale ?? locale()) === 'fr' && !empty($s['name_fr'])) {
        return (string) $s['name_fr'];
    }
    return (string) ($s['name_ar'] ?? $s['subject_name'] ?? '');
}

/** عبارة SQL لاسم المادة بلغة الواجهة؛ $alias اسم جدول subjects في الاستعلام */
function subject_sql(string $alias): string
{
    if (!preg_match('/^[a-z_]+$/', $alias)) {
        throw new \InvalidArgumentException('alias');
    }
    return locale() === 'fr' ? "COALESCE(NULLIF($alias.name_fr, ''), $alias.name_ar)" : "$alias.name_ar";
}

/** اسم المدرسة بلغة الواجهة (أو لغة الوثيقة): الاسم الفرنسي من الإعدادات إن وُجد */
function school_name(string $default = '', ?int $schoolId = null, ?string $locale = null): string
{
    $all = \App\Core\Settings::all($schoolId);
    if (($locale ?? locale()) === 'fr' && trim((string) ($all['school_name_fr'] ?? '')) !== '') {
        return (string) $all['school_name_fr'];
    }
    $n = (string) ($all['school_name'] ?? '');
    return $n !== '' ? $n : $default;
}
