<?php
/**
 * رفع الصور: حد الأبعاد 4000×4000 وفحص الذاكرة قبل فك الصورة (دون خادم ولا قاعدة).
 *   php tests/upload.php
 */
declare(strict_types=1);
define('BASE_PATH', sys_get_temp_dir() . '/upload_test_' . getmypid());
@mkdir(BASE_PATH . '/storage/uploads', 0777, true);
require __DIR__ . '/../app/Core/Upload.php';
/** الرسائل تمر بالترجمة (الاختبار لا يحمّل التطبيق كاملاً: قاموس العربية مباشرة) */
function __(string $key, array $vars = []): string
{
    static $d = null;
    $d ??= require __DIR__ . '/../lang/ar.php';
    return $d[$key] ?? $key;
}
use App\Core\Upload;

$ok = 0;
$fail = 0;
function check(bool $cond, string $msg): void
{
    global $ok, $fail;
    $cond ? $ok++ : $fail++;
    echo ($cond ? '  ✓ ' : 'FAIL: ') . $msg . "\n";
}
/** صورة PNG بأبعاد معينة (لون واحد ⇒ ملف صغير مهما كبرت الأبعاد: نفس فكرة «قنبلة الضغط») */
function png(int $w, int $h): array
{
    $f = tempnam(sys_get_temp_dir(), 'img');
    $im = imagecreate($w, $h);
    imagecolorallocate($im, 200, 30, 30);
    imagepng($im, $f, 9);
    imagedestroy($im);
    return ['name' => 'x.png', 'tmp_name' => $f, 'error' => UPLOAD_ERR_OK, 'size' => filesize($f)];
}

ini_set('memory_limit', '512M');
[$name, $err] = Upload::image(png(1200, 900), 'students');
check($name !== null && $err === null, 'صورة 1200×900 مقبولة ومصغّرة');
[$name, $err] = Upload::image(png(4000, 300), 'students');
check($name !== null, 'صورة على الحد تماماً (4000) مقبولة');
$big = png(4001, 300);
check($big['size'] < Upload::MAX_BYTES, 'ملف 4001×300 حجمه صغير (' . $big['size'] . ' بايت) فلا يوقفه حد الحجم');
[$name, $err] = Upload::image($big, 'students');
check($name === null && str_contains((string) $err, '4000'), 'صورة 4001 بكسل مرفوضة برسالة واضحة');
[$name, $err] = Upload::image(png(300, 8000), 'students');
check($name === null && str_contains((string) $err, 'كبيرة جداً'), 'صورة 300×8000 مرفوضة');

// فحص الذاكرة: خادم بذاكرة 64MB (أقل من InfinityFree) وصورة 3500×3500 (~83MB عند الفك)
ini_set('memory_limit', '64M');
check(Upload::memoryLimit() === 64 * 1024 * 1024, 'قراءة memory_limit = 64M');
check(!Upload::fitsInMemory(3500, 3500), 'تقدير الذاكرة: 3500×3500 لا تتسع في 64MB');
[$name, $err] = Upload::image(png(3500, 3500), 'students');
check($name === null && str_contains((string) $err, 'ذاكرة'), 'رفض لطيف قبل الفك بدل خطأ 500 قاتل');
check(Upload::fitsInMemory(1500, 1500), 'صورة هاتف عادية 1500×1500 تتسع في 64MB');
[$name, $err] = Upload::image(png(1500, 1500), 'students');
check($name !== null, 'وتُرفع فعلاً دون تجاوز الذاكرة');

exec('rm -rf ' . escapeshellarg(BASE_PATH));
echo "upload: ok=$ok fail=$fail\n";
exit($fail ? 1 : 0);
