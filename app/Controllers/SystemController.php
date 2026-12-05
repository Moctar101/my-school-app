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
        'pdo_mysql' => [true, 'ext.pdo_mysql.feature', null],
        'mbstring' => [true, 'ext.mbstring.feature', null],
        'json' => [true, 'ext.json.feature', null],
        'gd' => [false, 'ext.gd.feature', 'ext.gd.fallback'],
        'zip' => [false, 'ext.zip.feature', 'ext.zip.fallback'],
        'zlib' => [false, 'ext.zlib.feature', 'ext.zlib.fallback'],
        'iconv' => [false, 'ext.iconv.feature', 'ext.iconv.fallback'],
        'intl' => [false, 'ext.intl.feature', 'ext.intl.fallback'],
        'fileinfo' => [false, 'ext.fileinfo.feature', 'ext.fileinfo.fallback'],
        'openssl' => [false, 'ext.openssl.feature', 'ext.openssl.fallback'],
    ];

    public function index(): void
    {
        $ext = [];
        foreach (self::EXTENSIONS as $name => [$required, $feature, $fallback]) {
            $ok = $name === 'zip' ? Spreadsheet::zip() : extension_loaded($name);
            $feature = __($feature);
            $fallback = $fallback === null ? null : __($fallback);
            $ext[] = compact('name', 'required', 'feature', 'fallback', 'ok');
        }
        $dirs = [];
        foreach (['storage/cache', 'storage/logs', 'storage/uploads', 'storage/uploads/students', 'storage/uploads/branding'] as $d) {
            $p = BASE_PATH . '/' . $d;
            $dirs[$d] = is_dir($p) ? (is_writable($p) ? 'ok' : 'readonly') : 'missing';
        }
        $marker = BASE_PATH . '/storage/cache/schema_version';
        $this->view('platform/system', [
            'pageTitle' => __('diagnostic_du_serveur'), 'ext' => $ext, 'dirs' => $dirs,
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
