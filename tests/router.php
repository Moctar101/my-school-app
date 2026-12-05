<?php
/**
 * موجّه لخادم PHP المدمج (للتطوير والاختبار فقط؛ الإنتاج يستعمل .htaccess):
 *   php -S 127.0.0.1:8000 tests/router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($path, '/assets/') && !preg_match('/\.(php\d?|phtml|phar)$/i', $path) && is_file(dirname(__DIR__) . $path)) {
    return false;
}
// محاكاة خادم بلا ZipArchive (اختبار البدائل): ملف علامة يضعه الاختبار ثم يحذفه
if (is_file(dirname(__DIR__) . '/storage/cache/test-no-zip')) {
    define('TEST_NO_ZIP', true);
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/index.php';
