<?php
declare(strict_types=1);

use App\Core\Logger;

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit;
}

// ---------------------------------------------------------------
// التحميل التلقائي للأصناف: App\Core\Router => app/Core/Router.php
// ---------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, 4));
    // منع أي محاولة للتنقل في المسارات
    if (!preg_match('#^[A-Za-z0-9_/]+$#', $relative)) {
        return;
    }
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/Core/helpers.php';

// ---------------------------------------------------------------
// الإعدادات
// ---------------------------------------------------------------
$configFile = BASE_PATH . '/app/config/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    // قبل الإعداد لا قاعدة ولا جلسة: رسالة ثابتة باللغتين (i18n-data)
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem">'
       . '<h1 dir="rtl">التطبيق غير مُعد بعد</h1><p dir="rtl">انسخ الملف <code>app/config/config.sample.php</code> إلى ' // i18n-data
       . '<code>app/config/config.php</code> وعدّل بيانات قاعدة البيانات.</p>' // i18n-data
       . '<h1>Application non configurée</h1><p>Copiez <code>app/config/config.sample.php</code> vers '
       . '<code>app/config/config.php</code> et renseignez la base de données.</p></body>';
    exit;
}
$GLOBALS['__config'] = require $configFile;

$debug = (bool) config('app.debug', false);
date_default_timezone_set((string) config('app.timezone', 'Africa/Nouakchott'));
mb_internal_encoding('UTF-8');

// ---------------------------------------------------------------
// معالجة الأخطاء: لا تُعرض التفاصيل للمستخدم أبداً في وضع الإنتاج
// ---------------------------------------------------------------
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    // تنبيهات الإهمال (Deprecated) تُسجَّل فقط ولا توقف التطبيق، حتى لا يتعطل الموقع عند ترقية PHP
    if (in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
        Logger::info("Deprecated: $message in $file:$line");
        return true;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e) use ($debug): void {
    $ref = Logger::exception($e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (is_ajax()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'message' => __('msg.unexpected_error', ['ref' => $ref])], JSON_UNESCAPED_UNICODE);
        return;
    }
    if ($debug) {
        echo '<pre dir="ltr">' . e((string) $e) . '</pre>';
        return;
    }
    $reference = $ref;
    require BASE_PATH . '/app/Views/errors/500.php';
});

// ---------------------------------------------------------------
// HTTPS إجباري + ترويسات الحماية
// ---------------------------------------------------------------
if (config('app.force_https', false) && !is_https() && PHP_SAPI !== 'cli') {
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? '');
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

App\Core\Security::sendHeaders();

// ---------------------------------------------------------------
// الجلسة
// ---------------------------------------------------------------
App\Core\Session::start();

// ---------------------------------------------------------------
// ترقيات قاعدة البيانات التلقائية (مرة واحدة بعد كل تحديث)
// ---------------------------------------------------------------
App\Core\Migrator::ensure();
