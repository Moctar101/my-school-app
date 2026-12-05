<?php
declare(strict_types=1);

namespace App\Core;

/**
 * سجل الأخطاء داخل storage/logs (المجلد محجوب عن المتصفح).
 * لا يُسجَّل أبداً أي كلمة مرور أو بصمة كلمة مرور.
 */
final class Logger
{
    public static function exception(\Throwable $e): string
    {
        $ref = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $line = sprintf(
            "[%s] #%s %s: %s in %s:%d | %s %s | ip=%s\n%s\n",
            date('Y-m-d H:i:s'),
            $ref,
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $_SERVER['REQUEST_METHOD'] ?? '-',
            substr((string) ($_SERVER['REQUEST_URI'] ?? '-'), 0, 300),
            client_ip(),
            $e->getTraceAsString()
        );
        self::write($line);
        return $ref;
    }

    public static function info(string $message): void
    {
        self::write(sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message));
    }

    private static function write(string $line): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents($dir . '/app-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
