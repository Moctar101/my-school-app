<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    protected function redirect(string $path, array $query = []): void
    {
        header('Location: ' . url($path, $query));
        exit;
    }

    /** العودة لنفس الصفحة (فقط إلى روابط داخلية لمنع إعادة التوجيه المفتوح) */
    protected function back(string $fallback = '/'): void
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
            $p = (string) (parse_url($ref, PHP_URL_PATH) ?? '/');
            $q = parse_url($ref, PHP_URL_QUERY);
            header('Location: ' . $p . ($q ? '?' . $q : ''));
            exit;
        }
        $this->redirect($fallback);
    }

    protected function json(array $data, int $status = 200): void
    {
        Router::json($data, $status);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /** حفظ المدخلات لإعادة تعبئة النموذج بعد خطأ */
    protected function keepOld(array $data): void
    {
        unset($data['_token'], $data['password'], $data['password_confirmation'], $data['current_password']);
        Session::set('_old', $data);
    }

    protected function clearOld(): void
    {
        Session::forget('_old');
    }

    protected function query(string $key, $default = null)
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    protected function queryInt(string $key, int $default = 0): int
    {
        $v = $_GET[$key] ?? null;
        return (is_string($v) && ctype_digit($v)) ? (int) $v : $default;
    }

    protected function queryDate(string $key): ?string
    {
        $v = $this->query($key, '');
        return Validator::isDate((string) $v) ? (string) $v : null;
    }

    protected function notFound(string $msg = ''): never
    {
        $msg = $msg !== '' ? $msg : __('msg.not_found');
        View::error(404, $msg);
        exit;
    }
}
