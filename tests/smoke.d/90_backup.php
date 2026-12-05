<?php
/**
 * 2-6: النسخة الاحتياطية لكل مدرسة — التنزيل (المدير) والاسترجاع (المالك فقط) بمدرستين:
 * لا تُسترجع نسخة في مدرسة أخرى، ولا يتغير شيء في المدرسة الأخرى أبداً.
 * المتغيرات: $admin $acc $surv $owner $schoolId $base
 */
declare(strict_types=1);

echo "== 2-6: تنزيل النسخة (المدير)\n";
$falahId = (int) q("SELECT id FROM schools WHERE code = 'falah'")[0]['id'];
$fal = new Client($base);
$fal->get('/login');
$fal->post('/login', ['school_code' => 'falah', 'username' => 'admin', 'password' => 'Falah2026xx']);
$fal->get('/students/create');
$fcls = (int) q('SELECT id FROM classes WHERE school_id = ? LIMIT 1', [$falahId])[0]['id'];
$fal->post('/students', ['full_name' => 'تلميذ الفلاح', 'gender' => 'male', 'school_number' => '9901', 'class_id' => (string) $fcls, 'guardian_name' => 'ولي', 'guardian_phone' => '46111222', 'primary_guardian' => '1']);
$fm = $fal->follow();
check((bool) q("SELECT id FROM students WHERE full_name = 'تلميذ الفلاح' AND school_id = ?", [$falahId]), 'تلميذ في مدرسة الفلاح ' . (str_contains($fm, 'danger') ? strip_tags(mb_substr($fm, 0, 300)) : ''));

require_once dirname(__DIR__, 2) . '/app/Models/School.php';
$tables = App\Models\School::DATA_TABLES;
$snap = static function (int $sid) use ($tables): array {
    $o = [];
    foreach ($tables as $t) {
        $order = $t === 'settings' ? 'setting_key' : 'id';
        $o[$t] = md5(json_encode(q("SELECT * FROM `$t` WHERE school_id = ? ORDER BY $order", [$sid])));
    }
    return $o;
};
$counts = static function (int $sid) use ($tables): array {
    $o = [];
    foreach ($tables as $t) {
        $o[$t] = (int) q("SELECT COUNT(*) AS n FROM `$t` WHERE school_id = ?", [$sid])[0]['n'];
    }
    return $o;
};
$falahBefore = $snap($falahId);

$admin->get('/backup');
check(str_contains($admin->last, '/backup/download') && str_contains($admin->last, 'الدرجات'), 'صفحة النسخة الاحتياطية للمدير');
foreach ([$acc, $surv] as $c) {
    $c->get('/backup', 403);
    $c->get('/backup/download', 403);
}
check(true, 'المحاسب والمراقب: 403');
// صورة تلميذ حقيقية على القرص لتدخل في الملف
$photoName = bin2hex(random_bytes(16)) . '.jpg';
$photoPath = dirname(__DIR__, 2) . '/storage/uploads/students/' . $photoName;
@mkdir(dirname($photoPath), 0775, true);
file_put_contents($photoPath, "\xFF\xD8\xFF\xE0 test-photo");
q('UPDATE students SET photo = ? WHERE school_id = ? AND archived_at IS NULL ORDER BY id LIMIT 1', [$photoName, $schoolId]);
$najahAtBackup = $snap($schoolId);
$najahCounts = $counts($schoolId);
$zipBody = $admin->get('/backup/download', 200);
$tmp = sys_get_temp_dir() . '/najah-backup-' . getmypid() . '.zip';
file_put_contents($tmp, $zipBody);
$z = new ZipArchive();
check($z->open($tmp) === true && $z->locateName('data.json') !== false, 'ملف ZIP فيه data.json');
$data = json_decode((string) $z->getFromName('data.json'), true);
$photos = array_filter(array_column($data['tables']['students'], 'photo'));
$inZip = 0;
for ($i = 0; $i < $z->numFiles; $i++) {
    $inZip += str_starts_with((string) $z->getNameIndex($i), 'files/students/') ? 1 : 0;
}
$z->close();
check($data['school']['code'] === 'najah' && array_keys($data['tables']) === $tables, 'كل جداول DATA_TABLES للمدرسة');
check($data['counts'] === $najahCounts, 'الأعداد في الملف = الأعداد في القاعدة (' . array_sum($najahCounts) . ' سطراً)');
$foreign = 0;
foreach ($data['tables'] as $rows) {
    foreach ($rows as $r) {
        $foreign += (int) $r['school_id'] !== $schoolId ? 1 : 0;
    }
}
check($foreign === 0 && !str_contains(json_encode($data, JSON_UNESCAPED_UNICODE), 'تلميذ الفلاح'), 'لا سطر من مدرسة أخرى في النسخة');
check($inZip === count($photos) && $inZip >= 1, "صور التلاميذ داخل الملف ($inZip)");
unlink($photoPath);   // تُسترجع من الملف
check((int) q("SELECT COUNT(*) AS n FROM audit_log WHERE school_id = ? AND action = 'backup'", [$schoolId])[0]['n'] === 1, 'التنزيل مسجل في سجل النشاط');

echo "== 2-6: تعديلات بعد النسخة\n";
$admin->get('/students/create');
$cid = (int) q('SELECT id FROM classes WHERE school_id = ? LIMIT 1', [$schoolId])[0]['id'];
$admin->post('/students', ['full_name' => 'تلميذ بعد النسخة', 'gender' => 'female', 'school_number' => '9902', 'class_id' => (string) $cid, 'guardian_name' => 'ولي', 'guardian_phone' => '46999888', 'primary_guardian' => '1']);
$acc->get('/expenses');
$acc->post('/expenses', ['amount' => '777', 'date' => date('Y-m-d'), 'category' => 'وقود', 'note' => 'بعد النسخة']);
check($snap($schoolId) !== $najahAtBackup && q("SELECT id FROM students WHERE full_name = 'تلميذ بعد النسخة'"), 'بيانات النجاح تغيّرت بعد النسخة (تلميذ ومصروف)');

echo "== 2-6: الاسترجاع للمالك فقط\n";
$admin->get('/backup');
$admin->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $tmp, 'b.zip', 403);
$admin->get('/platform/schools/' . $schoolId . '/restore?t=' . str_repeat('a', 32), 403);
check(true, 'المدير لا يسترجع (403)');

echo "== 2-6: نسخة النجاح ← مدرسة الفلاح = مرفوض\n";
$owner->get('/platform/schools/' . $falahId);
check(str_contains($owner->last, '/backup" enctype'), 'نموذج الاسترجاع في صفحة المدرسة عند المالك');
$owner->upload('/platform/schools/' . $falahId . '/backup', [], 'file', $tmp, 'b.zip');
preg_match('/t=([a-f0-9]{32})/', (string) $owner->location, $m);
$tok = $m[1] ?? '';
$owner->follow();
check(str_contains($owner->last, 'النسخة لمدرسة أخرى') && !str_contains($owner->last, 'name="confirm_code"'), 'المعاينة: نسخة مدرسة أخرى ⇒ لا زر تأكيد');
$owner->post('/platform/schools/' . $falahId . '/restore', ['t' => $tok, 'confirm_code' => 'falah']);
check(str_contains($owner->follow(), 'لم يُسترجع شيء') && $snap($falahId) === $falahBefore, 'فرض التأكيد يدوياً مرفوض والفلاح لم تتغير');

echo "== 2-6: نسخة النجاح ← النجاح\n";
$owner->get('/platform/schools/' . $schoolId);
$owner->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $tmp, 'b.zip');
preg_match('/t=([a-f0-9]{32})/', (string) $owner->location, $m);
$tok = $m[1];
$owner->follow();
check(str_contains($owner->last, 'name="confirm_code"') && str_contains($owner->last, 'row-changed'), 'المعاينة: الأعداد الآن/بعد مع إبراز الفروق');
check($snap($schoolId) !== $najahAtBackup, 'المعاينة لا تغيّر شيئاً');
$owner->post('/platform/schools/' . $schoolId . '/restore', ['t' => $tok, 'confirm_code' => 'خطأ']);
check(str_contains($owner->follow(), 'اكتب رمز المدرسة') && $snap($schoolId) !== $najahAtBackup, 'رمز تأكيد خاطئ ⇒ لا شيء');
$owner->post('/platform/schools/' . $schoolId . '/restore', ['t' => $tok, 'confirm_code' => 'NAJAH']);
$msg = $owner->follow();
check(str_contains($msg, 'استُرجعت النسخة'), 'الاسترجاع تم: ' . (preg_match('/استُرجعت النسخة[^<]+/u', $msg, $mm) ? $mm[0] : ''));
$after = $snap($schoolId);
$diff = array_keys(array_filter($tables, static fn($t) => $after[$t] !== $najahAtBackup[$t]));
check(!$diff, 'النجاح عادت مطابقة للنسخة سطراً بسطر (كل الجداول)' . ($diff ? ': ' . implode(',', array_map(static fn($i) => $tables[$i], $diff)) : ''));
check(is_file($photoPath) && file_get_contents($photoPath) === "\xFF\xD8\xFF\xE0 test-photo", 'الصورة استُرجعت من الملف');
check(!q("SELECT id FROM students WHERE full_name = 'تلميذ بعد النسخة'") && !q("SELECT id FROM expenses WHERE note = 'بعد النسخة'"), 'ما أُضيف بعد النسخة حُذف');
$fd = array_keys(array_diff_assoc($snap($falahId), $falahBefore));
check(!$fd && q("SELECT id FROM students WHERE full_name = 'تلميذ الفلاح' AND school_id = ?", [$falahId]), 'مدرسة الفلاح لم يتغير فيها شيء' . ($fd ? ': ' . implode(',', $fd) : ''));
$admin->get('/students');
check(str_contains($admin->last, 'التلاميذ'), 'جلسة مدير النجاح ما زالت تعمل بعد الاسترجاع');
$chk = new Client($base);
$chk->get('/login');
$chk->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx']);
$chk->get('/payments');
check(true, 'الدخول بكلمات المرور المسترجعة يعمل');
$owner->get('/platform/schools/' . $schoolId . '/restore?t=' . $tok);
check(str_contains($owner->last, 'انتهت صلاحية'), 'الملف المؤقت حُذف بعد الاسترجاع');

echo "== 2-6: نسخ معدّلة يدوياً\n";
$after = $snap($schoolId);   // بعد تسجيلات الدخول أعلاه (last_login_at)
$tamper = static function (callable $fn) use ($tmp): string {
    $z = new ZipArchive();
    $z->open($tmp);
    $d = json_decode((string) $z->getFromName('data.json'), true);
    $z->close();
    $fn($d);
    $p = sys_get_temp_dir() . '/tampered-' . getmypid() . '-' . mt_rand() . '.json';
    file_put_contents($p, json_encode($d, JSON_UNESCAPED_UNICODE));
    return $p;
};
$falahStudent = q('SELECT * FROM students WHERE school_id = ? LIMIT 1', [$falahId])[0];
$cases = [
    'سطر بمعرّف تلميذ من الفلاح' => static function (&$d) use ($falahStudent, $schoolId) { $r = $falahStudent; $r['school_id'] = $schoolId; $d['tables']['students'][] = $r; },
    'سطر school_id للفلاح' => static function (&$d) use ($falahId) { $d['tables']['expenses'][0]['school_id'] = $falahId; },
    'جدول غريب' => static function (&$d) { $d['tables']['schools'] = [['id' => 1, 'school_id' => 1]]; },
    'تنسيق غير معروف' => static function (&$d) { $d['format'] = 'other'; },
];
foreach ($cases as $label => $fn) {
    $p = $tamper($fn);
    $owner->get('/platform/schools/' . $schoolId);
    $owner->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $p, 'x.json');
    $owner->follow();
    check(!str_contains($owner->last, 'name="confirm_code"') && $snap($schoolId) === $after && $snap($falahId) === $falahBefore, "مرفوض قبل أي تغيير: $label");
    @unlink($p);
}
$g = sys_get_temp_dir() . '/garbage-' . getmypid() . '.zip';
file_put_contents($g, 'not a backup');
$owner->get('/platform/schools/' . $schoolId);
$owner->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $g, 'g.zip');
check(str_contains($owner->follow(), 'ليس ملف نسخة') || str_contains($owner->last, 'غير مقروء'), 'ملف عشوائي: رسالة واضحة');
@unlink($g);

// نسخة json.gz (حين لا يتوفر ZipArchive على الخادم) تُقبل أيضاً
$gz = sys_get_temp_dir() . '/najah-' . getmypid() . '.json.gz';
file_put_contents($gz, gzencode(json_encode($data, JSON_UNESCAPED_UNICODE)));
$owner->get('/platform/schools/' . $schoolId);
$owner->upload('/platform/schools/' . $schoolId . '/backup', [], 'file', $gz, 'n.json.gz');
$owner->follow();
check(str_contains($owner->last, 'name="confirm_code"'), 'نسخة json.gz مقروءة');
@unlink($gz);
@unlink($tmp);
@unlink($photoPath);
q('UPDATE students SET photo = NULL WHERE photo = ?', [$photoName]);
