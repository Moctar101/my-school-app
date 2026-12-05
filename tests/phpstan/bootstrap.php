<?php
// تهيئة PHPStan: ثوابت يعرّفها index.php و app/routes.php وقت التشغيل
define('BASE_PATH', dirname(__DIR__, 2));
spl_autoload_register(static function (string $c): void {
    if (str_starts_with($c, 'App\\')) {
        $f = BASE_PATH . '/app/' . str_replace('\\', '/', substr($c, 4)) . '.php';
        if (is_file($f)) {
            require_once $f;
        }
    }
});
require_once BASE_PATH . '/app/Core/helpers.php';
