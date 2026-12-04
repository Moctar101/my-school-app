<?php
/**
 * موجّه لخادم PHP المدمج (للتطوير والاختبار فقط؛ الإنتاج يستعمل .htaccess):
 *   php -S 127.0.0.1:8000 tests/router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($path, '/assets/') && !preg_match('/\.(php\d?|phtml|phar)$/i', $path) && is_file(dirname(__DIR__) . $path)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/index.php';
