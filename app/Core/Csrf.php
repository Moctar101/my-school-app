<?php
declare(strict_types=1);

namespace App\Core;

/**
 * رمز CSRF واحد لكل جلسة، يُتحقق منه مركزياً في الموجّه لكل طلب POST.
 * يُقبل من الحقل _token أو من الترويسة X-CSRF-Token (لطلبات fetch).
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function verifyRequest(): bool
    {
        $sent = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || $sent === '' || empty($_SESSION['_csrf'])) {
            return false;
        }
        if (!hash_equals((string) $_SESSION['_csrf'], $sent)) {
            return false;
        }
        // طبقة إضافية: رفض الطلبات القادمة من موقع آخر إن أرسل المتصفح Origin
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && $origin !== 'null') {
            $host = parse_url($origin, PHP_URL_HOST);
            $self = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
            if ($host !== null && $self !== '' && strcasecmp((string) $host, $self) !== 0) {
                return false;
            }
        }
        return true;
    }
}
