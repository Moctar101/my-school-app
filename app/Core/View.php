<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * عرض قالب داخل تخطيط.
     * $layout: 'app' (الواجهة الكاملة) | 'auth' | 'print' | null (بدون تخطيط)
     */
    public static function render(string $view, array $data = [], ?string $layout = 'app'): void
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        $data['content'] = $content;
        echo self::capture('layouts/' . $layout, $data);
    }

    public static function capture(string $view, array $data = []): string
    {
        if (!preg_match('#^[a-z0-9_/\-]+$#', $view)) {
            throw new \InvalidArgumentException('Invalid view name');
        }
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function partial(string $view, array $data = []): void
    {
        echo self::capture('partials/' . $view, $data);
    }

    public static function error(int $code, string $message): void
    {
        http_response_code($code);
        $titles = [403 => 'غير مسموح', 404 => 'غير موجود', 405 => 'طريقة غير مسموحة', 419 => 'انتهت صلاحية النموذج', 500 => 'خطأ في الخادم'];
        $data = ['code' => $code, 'title' => $titles[$code] ?? 'خطأ', 'message' => $message, 'pageTitle' => $titles[$code] ?? 'خطأ'];
        try {
            self::render('errors/error', $data, Auth::check() ? 'app' : 'auth');
        } catch (\Throwable $e) {
            echo '<h1>' . $code . '</h1><p>' . e($message) . '</p>';
        }
    }
}
