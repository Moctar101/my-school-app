<?php
/**
 * 2-ب (2): الواجهة الفرنسية — تبديل اللغة للزائر وللمستخدم (users.locale)، الاتجاه وBootstrap،
 * تنسيق الأرقام والأوقية، رسائل الأخطاء وواتساب بالفرنسية، وترقية القاعدة v12.
 */
declare(strict_types=1);

function e_html(string $s): string { return htmlspecialchars($s, ENT_QUOTES); }
$hasArabic = static fn(string $s): bool => (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $s);

echo "== 2-ب (2): ترقية القاعدة v12\n";
$marker = dirname(__DIR__, 2) . '/storage/cache/schema_version';
$en = q('SELECT e.id, e.student_id FROM enrollments e JOIN students s ON s.id = e.student_id AND s.archived_at IS NULL WHERE e.school_id = ? AND e.school_year_id = (SELECT MAX(school_year_id) FROM enrollments WHERE school_id = ?) ORDER BY e.id LIMIT 1', [$schoolId, $schoolId])[0];
$sid1 = (int) $en['student_id'];
$eid1 = (int) $en['id'];
q('ALTER TABLE users DROP COLUMN locale');
q("INSERT INTO attendance_students (school_id, enrollment_id, date, period, status) VALUES (?, ?, '2020-01-06', 'الحصة 3', 'absent'), (?, ?, '2020-01-07', 'الفترة الصباحية', 'late')", [$schoolId, $eid1, $schoolId, $eid1]); // i18n-data
file_put_contents($marker, '11');
$admin->get('/');
$cols = q("SELECT COLUMN_DEFAULT d FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'locale'");
$per = array_column(q("SELECT date, period FROM attendance_students WHERE enrollment_id = ? AND date IN ('2020-01-06','2020-01-07') ORDER BY date", [$eid1]), 'period');
check(count($cols) === 1 && trim((string) file_get_contents($marker)) === schema_latest(), 'v11 ⇒ عمود users.locale وآخر إصدار');
check($per === ['s3', 'am'], 'الفترات العربية القديمة ⇒ رموز (s3, am)');
q("DELETE FROM attendance_students WHERE enrollment_id = ? AND date IN ('2020-01-06','2020-01-07')", [$eid1]);

echo "== 2-ب (2): الزائر\n";
$v = new Client($base);
$v->get('/login');
check(str_contains($v->last, '<html lang="ar" dir="rtl">') && str_contains($v->last, 'bootstrap.rtl.min.css'), 'افتراضياً: عربية من اليمين');
$v->post('/lang', ['locale' => 'fr']);
check($v->cookie('lang') === 'fr', 'اختيار الفرنسية يُحفظ في كعكة lang');
$v->get('/login');
check(str_contains($v->last, '<html lang="fr" dir="ltr">') && str_contains($v->last, 'bootstrap.min.css') && !str_contains($v->last, 'bootstrap.rtl'), 'الدخول بالفرنسية: ltr وBootstrap LTR');
check(str_contains($v->last, 'Se connecter') && str_contains($v->last, '"js.no_results":"Aucun résultat"'), 'نصوص الصفحة وJavaScript بالفرنسية');
$v->post('/login', ['school_code' => 'najah', 'username' => 'admin', 'password' => 'wrong-pass-1'], 302);
$v->get('/login');
check(str_contains($v->last, 'incorrect') || str_contains($v->last, 'Identifiants'), 'رسالة خطأ الدخول بالفرنسية');
$v->post('/lang', ['locale' => 'xx']);
check($v->cookie('lang') === 'fr', 'لغة غير معروفة ⇒ تجاهل');

echo "== 2-ب (2): المستخدم\n";
$fr = new Client($base);
$fr->get('/login');
$fr->post('/lang', ['locale' => 'fr']);
$fr->post('/login', ['school_code' => 'najah', 'username' => 'admin', 'password' => 'Madrasa2026x']);
$uid = (int) q("SELECT id FROM users WHERE school_id = ? AND username = 'admin'", [$schoolId])[0]['id'];
check(q('SELECT locale FROM users WHERE id = ?', [$uid])[0]['locale'] === 'fr', 'اللغة المختارة قبل الدخول تصبح لغة الحساب');
$fr->get('/');
check(str_contains($fr->last, 'dir="ltr"') && str_contains($fr->last, '<span>Élèves</span>') && str_contains($fr->last, '<span>Accueil</span>'), 'لوحة التحكم بالفرنسية');
check(str_contains($fr->last, 'action="/lang"') && str_contains($fr->last, '>ع</button>'), 'زر التبديل إلى العربية في الشريط');
$fr->dropCookie('lang');
$fr->get('/students');
check(str_contains($fr->last, 'dir="ltr"'), 'لغة الحساب تبقى حتى بلا كعكة (جهاز آخر)');
// الأرقام والأوقية
q('UPDATE settings SET setting_value = setting_value WHERE 0');
$fr->get('/payments');
check((bool) preg_match('/\d\x{202F}\d{3}( MRU)?/u', $fr->last) && str_contains($fr->last, ' MRU'), 'المبالغ: فاصل آلاف ضيق و MRU');
check(!str_contains($fr->last, 'أوقية'), 'لا «أوقية» في الواجهة الفرنسية');
// رسالة تحقق بالفرنسية
$fr->post('/students', ['full_name' => '', 'gender' => 'm']);
$fr->follow();
check(str_contains($fr->last, 'obligatoire') || str_contains($fr->last, 'requis'), 'أخطاء التحقق بالفرنسية');
// رسالة واتساب الغياب بالفرنسية (قالب الإعداد الافتراضي)
q("DELETE FROM settings WHERE school_id = ? AND setting_key = 'wa_absence'", [$schoolId]);
q("INSERT IGNORE INTO attendance_students (school_id, enrollment_id, date, period, status) VALUES (?, ?, CURDATE(), 'day', 'absent')", [$schoolId, $eid1]);
$fr->get('/attendance/notice/' . $sid1);
preg_match('#wa\.me/\d+\?text=([^"]+)"#', $fr->last, $m);
$wa = urldecode(html_entity_decode($m[1] ?? ''));
check($wa !== '' && str_contains($wa, 'Bonjour') && !str_contains($wa, 'السلام'), 'نص واتساب الغياب بالفرنسية');
// نص افتراضي حُفظ كما هو بالعربية من صفحة الإعدادات ⇒ يبقى مترجماً
$arDict = require dirname(__DIR__, 2) . '/lang/ar.php';
q("INSERT INTO settings (school_id, setting_key, setting_value) VALUES (?, 'wa_absence', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$schoolId, str_replace("\n", "\r\n", $arDict['tpl.wa_absence'])]);
$fr->get('/attendance/notice/' . $sid1);
preg_match('#wa\.me/\d+\?text=([^"]+)"#', $fr->last, $m);
check(str_contains(urldecode(html_entity_decode($m[1] ?? '')), 'Bonjour'), 'قالب واتساب المحفوظ بنصه العربي الافتراضي ⇒ يُترجم');
// التصنيفات الافتراضية للمصاريف وأسماء المواد بالفرنسية
$fr->get('/expenses');
check(str_contains($fr->last, 'Carburant') && !str_contains($fr->last, '>وقود<'), 'تصنيفات المصاريف الافتراضية بالفرنسية'); // i18n-data
$fr->get('/attendance/roll?class_id=' . (int) q('SELECT class_id FROM enrollments WHERE id = ?', [$eid1])[0]['class_id']);
$nfr = q("SELECT name_fr FROM subjects WHERE school_id = ? AND name_fr <> '' LIMIT 1", [$schoolId])[0]['name_fr'] ?? 'x';
$fr->get('/subjects');
check(str_contains($fr->last, e_html($nfr)), 'أسماء المواد بالفرنسية (name_fr)');
// صفحة طباعة
$cid = (int) q('SELECT id FROM classes WHERE school_id = ? ORDER BY id LIMIT 1', [$schoolId])[0]['id'];
$fr->get('/students/print?class_id=' . $cid);
check(str_contains($fr->last, '<html lang="fr" dir="ltr">'), 'صفحات الطباعة بالفرنسية');
// العودة للعربية
$fr->post('/lang', ['locale' => 'ar']);
$fr->get('/');
check(q('SELECT locale FROM users WHERE id = ?', [$uid])[0]['locale'] === 'ar' && str_contains($fr->last, 'dir="rtl"'), 'العودة إلى العربية تُحفظ في الحساب');
$admin->get('/');
check(str_contains($admin->last, 'dir="rtl"') && !$hasArabic('Élèves'), 'المستخدمون الآخرون لم يتأثروا');
