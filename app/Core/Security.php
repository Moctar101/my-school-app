<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    /** ترويسات الحماية تُرسل مع كل استجابة ديناميكية */
    public static function sendHeaders(): void
    {
        if (headers_sent() || PHP_SAPI === 'cli') {
            return;
        }
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
            . "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'none'; "
            . "form-action 'self'; base-uri 'self'; object-src 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        // بيانات التلاميذ والمال حساسة: لا تُخزَّن في ذاكرة المتصفح أو الوسطاء
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        if (is_https()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
