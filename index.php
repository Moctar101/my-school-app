<?php
/**
 * نقطة الدخول الوحيدة للتطبيق (Front Controller).
 * كل الطلبات تمر من هنا؛ لا يوجد أي ملف PHP آخر قابل للوصول من المتصفح.
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__);

require BASE_PATH . '/app/bootstrap.php';

$router = new App\Core\Router();
require BASE_PATH . '/app/routes.php';
$router->dispatch();
