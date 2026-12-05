<?php
declare(strict_types=1);

namespace App\Core;

/**
 * الموجّه: كل مسار يُعلن صراحةً الأدوار المسموح لها.
 * الفحص يتم هنا مركزياً قبل تنفيذ أي متحكم، ومعه فحص CSRF لكل POST.
 * أي مسار غير مُعرّف = 404، وأي مسار بلا أدوار = مرفوض افتراضياً.
 */
final class Router
{
    public const PUBLIC = 'public';   // متاح للجميع (الدخول، الشعار)
    public const ANY = [Auth::ADMIN, Auth::OBSERVER, Auth::ACCOUNTANT];
    public const OWNER = [Auth::OWNER];
    public const EVERYONE = [Auth::ADMIN, Auth::OBSERVER, Auth::ACCOUNTANT, Auth::TEACHER, Auth::OWNER];
    /** صفحات متاحة حتى لو كانت المدرسة موقوفة أو منتهية الاشتراك */
    private const STATE_FREE = ['/logout', '/subscription', '/profile', '/profile/password', '/platform/leave'];

    /** @var array<int,array{method:string,regex:string,handler:array,roles:mixed}> */
    private array $routes = [];

    public function get(string $pattern, array $handler, $roles): void
    {
        $this->add('GET', $pattern, $handler, $roles);
    }

    public function post(string $pattern, array $handler, $roles): void
    {
        $this->add('POST', $pattern, $handler, $roles);
    }

    private function add(string $method, string $pattern, array $handler, $roles): void
    {
        // {id} وأمثاله أرقام، و{code} رمز مدرسة (حروف لاتينية صغيرة وأرقام وشرطة)
        $regex = '#^' . preg_replace_callback('#\{(\w+)\}#', fn ($m) => '(?P<' . $m[1] . '>' . ($m[1] === 'code' ? '[a-z0-9-]{2,20}' : '\d+') . ')', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'roles');
    }

    public function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $path = current_path();

        $allowedMethods = [];
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method) {
                $allowedMethods[] = $r['method'];
                continue;
            }
            $params = [];
            foreach (array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY) as $k => $v) {
                $params[$k] = $k === 'code' ? $v : (int) $v;
            }
            $this->guard($r['roles'], $method);
            [$class, $action] = $r['handler'];
            $controller = new $class();
            $controller->$action(...array_values($params));
            return;
        }

        if ($allowedMethods) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowedMethods)));
            View::error(405, 'طريقة الطلب غير مسموحة لهذا الرابط.');
            return;
        }
        View::error(404, 'الصفحة التي تبحث عنها غير موجودة أو نُقلت.');
    }

    private function guard($roles, string $method): void
    {
        if ($method === 'POST' && !Csrf::verifyRequest()) {
            http_response_code(419);
            if (is_ajax()) {
                self::json(['ok' => false, 'message' => 'انتهت صلاحية النموذج. حدّث الصفحة وأعد المحاولة.'], 419);
            }
            Session::flash('danger', 'انتهت صلاحية النموذج. أعد المحاولة.');
            View::error(419, 'انتهت صلاحية النموذج (حماية CSRF). ارجع للصفحة السابقة وحدّثها ثم أعد المحاولة.');
            exit;
        }

        if ($roles === self::PUBLIC) {
            return;
        }
        if (!is_array($roles) || $roles === []) {
            View::error(403, 'غير مسموح.');
            exit;
        }
        if (!Auth::check()) {
            if (is_ajax()) {
                self::json(['ok' => false, 'message' => 'انتهت الجلسة، سجّل الدخول من جديد.'], 401);
            }
            if ($method === 'GET') {
                Session::set('_intended', current_path() . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
            }
            header('Location: ' . url('/login'));
            exit;
        }
        $path = current_path();
        $raw = Auth::rawUser();

        // وضع الصيانة: يمر المالك وحسابات الاختبار فقط
        if (Settings::platform('maintenance') === '1' && $raw['role_id'] !== Auth::OWNER && (int) ($raw['is_tester'] ?? 0) !== 1
            && $path !== '/logout') {
            http_response_code(503);
            View::render('errors/state', ['pageTitle' => 'صيانة', 'state' => 'maintenance',
                'message' => Settings::platform('maintenance_message')], 'auth');
            exit;
        }

        $ownerRoute = $roles === self::OWNER;
        if ($ownerRoute) {
            if (!Auth::isOwner()) {
                $this->deny();
            }
            return;
        }

        // المالك خارج أي مدرسة يُوجَّه إلى لوحته
        if (Auth::isOwner() && !Tenant::impersonating() && !in_array(Auth::OWNER, $roles, true)) {
            header('Location: ' . url('/platform'));
            exit;
        }

        // حالة المدرسة: قيد المراجعة / موقوفة / انتهى الاشتراك
        if (Tenant::id() > 0 && !Tenant::impersonating() && !in_array($path, self::STATE_FREE, true)) {
            $state = Tenant::state(Tenant::school());
            if ($state === 'readonly') {
                // انتهى الاشتراك حديثاً: القراءة والطباعة والتصدير مسموحة (كل طلبات GET)، وأي تعديل (POST) مرفوض
                if ($method !== 'GET' && $method !== 'HEAD') {
                    $msg = 'انتهى اشتراك المدرسة: الحساب في وضع القراءة والتصدير فقط حتى ' . date_ar(Tenant::lockDate(Tenant::school()))
                        . '. جدّد الاشتراك لاستئناف التعديل.';
                    if (is_ajax()) {
                        self::json(['ok' => false, 'message' => $msg], 403);
                    }
                    Session::flash('warning', $msg);
                    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
                    $host = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
                    $back = ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host)
                        ? (string) (parse_url($ref, PHP_URL_PATH) ?? '/') . (($q = parse_url($ref, PHP_URL_QUERY)) ? '?' . $q : '')
                        : url('/');
                    header('Location: ' . $back, true, 303);
                    exit;
                }
            } elseif ($state !== 'active') {
                if (is_ajax()) {
                    self::json(['ok' => false, 'message' => 'حساب المدرسة غير مفعّل حالياً.'], 403);
                }
                http_response_code(403);
                View::render('errors/state', ['pageTitle' => 'حساب المدرسة', 'state' => $state, 'school' => Tenant::school()], 'auth');
                exit;
            }
        }

        if (!Auth::hasRole($roles)) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        Audit::log('forbidden', 'route', null, ['path' => current_path()]);
        if (is_ajax()) {
            self::json(['ok' => false, 'message' => 'لا تملك صلاحية هذا الإجراء.'], 403);
        }
        View::error(403, 'لا تملك صلاحية الوصول إلى هذه الصفحة.');
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        exit;
    }
}
