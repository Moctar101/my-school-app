<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Core\Upload;

/** تقديم الصور المحفوظة خارج المجلد العام بعد التحقق من الصلاحية */
final class MediaController extends Controller
{
    public function studentPhoto(int $id): void
    {
        $photo = DB::value('SELECT photo FROM students WHERE id = ? AND school_id = ?', [$id, sid()]);
        $path = Upload::path('students', self::normalize((string) $photo));
        if (!$path) {
            http_response_code(404);
            exit;
        }
        Upload::serve($path);
    }

    /** الشعار عام لأنه يظهر في صفحة الدخول والوصولات */
    public function logo(): void
    {
        // شعار المدرسة الحالية، أو شعار المنصة في صفحات الزوار
        // صفحة دخول مدرسة معيّنة (/s/code): شعارها هي
        $id = sid();
        if (!$id && is_string($_GET['s'] ?? null) && preg_match('/^[a-z0-9-]{2,20}$/', $_GET['s'])) {
            $id = (int) \App\Core\DB::value("SELECT id FROM schools WHERE code = ? AND status <> 'pending'", [$_GET['s']]);
        }
        $path = Upload::path('branding', (string) Settings::get('logo_file', '', $id))
            ?? Upload::path('branding', (string) Settings::platform('logo_file', ''));
        if (!$path) {
            $path = BASE_PATH . '/assets/img/logo.png';
        }
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** دعم الصور القديمة المخزنة بصيغة uploads/students/xxxx.jpg */
    public static function normalize(string $photo): string
    {
        return basename(str_replace('\\', '/', $photo));
    }
}
