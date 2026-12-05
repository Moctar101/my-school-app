<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Migrator;
use App\Core\Spreadsheet;

/**
 * تشخيص الخادم (مالك المنصة): الامتدادات المتوفرة، وحدود PHP، والمجلدات القابلة للكتابة،
 * وما يعمل بديلاً حين يغيب امتداد (مثلاً: بلا ZipArchive ⇒ قالب CSV ونسخة json.gz).
 */
final class SystemController extends Controller
{
    /** امتداد => [ضروري؟، ما يتأثر، البديل حين يغيب] */
    public const EXTENSIONS = [
        'pdo_mysql' => [true, 'قاعدة البيانات', null],
        'mbstring'  => [true, 'النصوص العربية', null],
        'json'      => [true, 'الإعدادات والاستيراد', null],
        'gd'        => [false, 'تصغير الصور على الخادم وصورة الشعار', 'الصور تُصغَّر في المتصفح قبل الرفع، وتُحفظ كما هي'],
        'zip'       => [false, 'قالب Excel والاستيراد من xlsx والنسخة الاحتياطية بالصور', 'قالب CSV، واستيراد CSV فقط، ونسخة احتياطية json.gz بلا صور'],
        'zlib'      => [false, 'ضغط الصفحات والنسخة json.gz', 'صفحات غير مضغوطة، ونسخة JSON'],
        'iconv'     => [false, 'تحويل ملفات CSV العربية القديمة', 'جدول تحويل Windows-1256 مدمج'],
        'intl'      => [false, 'تنسيق التواريخ والأرقام', 'تنسيق مدمج في التطبيق'],
        'fileinfo'  => [false, 'فحص نوع الملفات المرفوعة', 'فحص التوقيع في بداية الملف'],
        'openssl'   => [false, 'الاتصالات المشفرة الصادرة', 'لا يحتاجها التطبيق حالياً'],
    ];

    public function index(): void
    {
        $ext = [];
        foreach (self::EXTENSIONS as $name => [$required, $feature, $fallback]) {
            $ok = $name === 'zip' ? Spreadsheet::zip() : extension_loaded($name);
            $ext[] = compact('name', 'required', 'feature', 'fallback', 'ok');
        }
        $dirs = [];
        foreach (['storage/cache', 'storage/logs', 'storage/uploads', 'storage/uploads/students', 'storage/uploads/branding'] as $d) {
            $p = BASE_PATH . '/' . $d;
            $dirs[$d] = is_dir($p) ? (is_writable($p) ? 'ok' : 'readonly') : 'missing';
        }
        $marker = BASE_PATH . '/storage/cache/schema_version';
        $this->view('platform/system', [
            'pageTitle' => 'تشخيص الخادم', 'ext' => $ext, 'dirs' => $dirs,
            'php' => PHP_VERSION, 'sapi' => PHP_SAPI,
            'db' => (string) DB::value('SELECT VERSION()'),
            'schema' => ['code' => Migrator::VERSION, 'db' => is_file($marker) ? (int) trim((string) file_get_contents($marker)) : null],
            'ini' => [
                'upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size'),
                'memory_limit' => ini_get('memory_limit'), 'max_execution_time' => ini_get('max_execution_time'),
                'max_input_vars' => ini_get('max_input_vars'),
            ],
            'tz' => date_default_timezone_get() . ' · ' . date('Y-m-d H:i'),
        ]);
    }
}
