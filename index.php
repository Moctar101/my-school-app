<?php
/**
 * نقطة الدخول الوحيدة للتطبيق (Front Controller).
 * كل الطلبات تمر من هنا؛ لا يوجد أي ملف PHP آخر قابل للوصول من المتصفح.
 * استثناء وحيد: /upgrade (مقفلة بـ setup_key).
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__);

// صفحة ترقية قاعدة البيانات: مستقلة عن التطبيق لأنها تعمل على البنية القديمة
$__base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
if (in_array(rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'), [$__base . '/upgrade'], true)) {
    require BASE_PATH . '/app/Upgrade/page.php';
    exit;
}

require BASE_PATH . '/app/bootstrap.php';

$router = new App\Core\Router();
require BASE_PATH . '/app/routes.php';
$router->dispatch();
