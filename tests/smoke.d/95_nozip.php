<?php
/**
 * 2-ب (0): خادم بلا ZipArchive — صفحة التشخيص للمالك، وقالب CSV بدل Excel، ونسخة احتياطية json.gz.
 * يحاكي غياب الامتداد بملف علامة يقرؤه tests/router.php فقط.
 */
declare(strict_types=1);

echo "== 2-ب (0): تشخيص الخادم\n";
$owner->get('/platform/system');
check(str_contains($owner->last, 'pdo_mysql') && str_contains($owner->last, 'upload_max_filesize') && str_contains($owner->last, 'storage/uploads'), 'صفحة التشخيص: الامتدادات والحدود والمجلدات');
$admin->get('/platform/system', 403);
check(true, 'التشخيص للمالك فقط');

$flag = dirname(__DIR__, 2) . '/storage/cache/test-no-zip';
file_put_contents($flag, '1');
register_shutdown_function(static fn() => @unlink($flag));
try {
    echo "== 2-ب (0): بلا ZipArchive\n";
    $owner->get('/platform/system');
    check((bool) preg_match('#<b class="ltr num">zip</b>.*?غير متوفر.*?قالب CSV#su', $owner->last), 'التشخيص: zip غير متوفر مع البديل');
    $admin->get('/students/import');
    check(!str_contains($admin->last, 'format=xlsx') && str_contains($admin->last, 'غير مدعوم على هذا الخادم'), 'الاستيراد: لا زر قالب Excel');
    $body = $admin->get('/students/import/template?format=xlsx');
    check(!str_starts_with($body, 'PK') && str_contains($body, 'الاسم الكامل'), 'طلب قالب xlsx ⇒ CSV');
    $admin->get('/backup');
    check(str_contains($admin->last, 'JSON.GZ'), 'صفحة النسخة: صيغة json.gz');
    $gz = $admin->get('/backup/download');
    $json = json_decode((string) @gzdecode($gz), true);
    check(str_starts_with($gz, "\x1f\x8b") && ($json['school']['code'] ?? '') === 'najah', 'النسخة json.gz بكل البيانات');
    $p = sys_get_temp_dir() . '/nozip-' . getmypid() . '.json.gz';
    file_put_contents($p, $gz);
    $owner->get('/platform/schools/' . $schoolId);
    $owner->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $p, 'n.json.gz');
    $owner->follow();
    check(str_contains($owner->last, 'name="confirm_code"'), 'استرجاع json.gz ممكن بلا zip (المعاينة جاهزة)');
    @unlink($p);
} finally {
    @unlink($flag);
}
$owner->get('/platform/system');
check(!preg_match('#<b class="ltr num">zip</b>.*?غير متوفر#su', explode('</tr>', strstr($owner->last, '>zip<') ?: '')[0] ?? ''), 'بعد إزالة المحاكاة: zip متوفر');
