<?php
/**
 * 2-ب (3): الكشف ثنائي اللغة — لغة لكل مرحلة (ar / fr / bi)، أسماء المواد بالفرنسية،
 * التقديرات والقرار بالفرنسية، والطباعة الجماعية بنفس اللغة، وترقية v13 لأسماء المواد.
 */
declare(strict_types=1);

$hasAr = static fn(string $s): bool => (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $s);

echo "== 2-ب (3): ترقية القاعدة v13 (أسماء المواد بالفرنسية)\n";
$marker = dirname(__DIR__, 2) . '/storage/cache/schema_version';
q("UPDATE subjects SET name_fr = 'Langue arabe' WHERE school_id = ? AND name_ar = 'اللغة العربية'", [$schoolId]); // i18n-data
q("UPDATE subjects SET name_fr = NULL WHERE school_id = ? AND name_ar = 'الرياضيات'", [$schoolId]); // i18n-data
q("UPDATE subjects SET name_fr = 'Maths (perso)' WHERE school_id = ? AND name_ar = 'الفيزياء والكيمياء'", [$schoolId]); // i18n-data
file_put_contents($marker, '12');
$admin->get('/');
$fr = static fn(string $ar) => q('SELECT name_fr FROM subjects WHERE school_id = ? AND name_ar = ? LIMIT 1', [$schoolId, $ar])[0]['name_fr'] ?? null;
check($fr('اللغة العربية') === 'Arabe' && $fr('الرياضيات') === 'Mathématiques', 'الاسم الافتراضي القديم يُحدَّث والفارغ يُملأ'); // i18n-data
check($fr('الفيزياء والكيمياء') === 'Maths (perso)', 'الاسم الذي غيّره المدير لا يُمس'); // i18n-data
q("UPDATE subjects SET name_fr = 'Physique-Chimie' WHERE school_id = ? AND name_ar = 'الفيزياء والكيمياء'", [$schoolId]); // i18n-data

$sec = (int) q("SELECT e.student_id FROM enrollments e JOIN classes c ON c.id = e.class_id WHERE c.school_id = ? AND c.level_code = '1AC'
                AND EXISTS (SELECT 1 FROM results r WHERE r.enrollment_id = e.id) ORDER BY e.student_id LIMIT 1", [$schoolId])[0]['student_id'];
$secClass = (int) q("SELECT e.class_id FROM enrollments e JOIN classes c ON c.id = e.class_id WHERE e.student_id = ? AND c.level_code = '1AC'", [$sec])[0]['class_id'];
$pri = (int) q("SELECT e.student_id FROM enrollments e JOIN classes c ON c.id = e.class_id WHERE c.school_id = ? AND c.level_code LIKE '%AF' ORDER BY e.id LIMIT 1", [$schoolId])[0]['student_id'];

echo "== 2-ب (3): الإعداد الافتراضي\n";
$admin->get('/results/transcript/' . $pri . '?term=1');
check(str_contains($admin->last, 'كشف درجات الفصل الأول') && str_contains($admin->last, 'Relevé de notes — 1er trimestre')
    && str_contains($admin->last, 'class="tr-alt"'), 'الأساسي افتراضياً ثنائي اللغة (العربية وتحتها الفرنسية)');
$admin->get('/results/transcript/' . $sec . '?term=1');
check(str_contains($admin->last, 'بطاقة نتائج الفصل الأول') && !str_contains($admin->last, 'Bulletin de notes —') && !str_contains($admin->last, 'class="tr-alt"'),
    'الإعدادي افتراضياً بالعربية');
check(str_contains($admin->last, 'République Islamique de Mauritanie'), 'الرأس الرسمي باللغتين دائماً');

echo "== 2-ب (3): كشف بالفرنسية\n";
$admin->get('/results/transcript/' . $sec . '?term=1&lang=fr');
$body = substr($admin->last, (int) strpos($admin->last, '<table class="tr-student"'));
$body = (string) preg_replace('#<td class="tr-ar".*?</td>#s', '', $body);
check(str_contains($admin->last, '<html lang="fr" dir="ltr">') && str_contains($admin->last, 'Bulletin de notes — 1er trimestre'), '?lang=fr: الصفحة والعنوان بالفرنسية');
check(str_contains($body, 'Mathématiques') && str_contains($body, 'Moy. devoirs') && str_contains($body, 'Appréciation'), 'أسماء المواد والأعمدة بالفرنسية');
check((bool) preg_match('/\b(Excellent|Très bien|Bien|Assez bien|Passable|Insuffisant|Très insuffisant)\b/u', $body), 'التقديرات بالفرنسية');
check((bool) preg_match('/\d+,\d{2}/', $body), 'الأعداد العشرية بفاصلة فرنسية');
$noNames = (string) preg_replace('#<b>[^<]*</b>#u', '', $body); // الاسم والقسم بيانات
check(!$hasAr(strip_tags($noNames)), 'لا عربية في جسم الكشف الفرنسي (عدا اسم التلميذ)');
check(q('SELECT locale FROM users WHERE school_id = ? AND username = ?', [$schoolId, 'admin'])[0]['locale'] === 'ar', 'طباعة كشف فرنسي لا تغيّر لغة واجهة المستخدم');
$admin->get('/');
check(str_contains($admin->last, 'dir="rtl"'), 'الواجهة تبقى بالعربية بعد الطباعة');
$admin->get('/results/transcript/' . $sec . '?term=1&lang=xx');
check(str_contains($admin->last, 'بطاقة نتائج الفصل الأول'), 'لغة غير معروفة ⇒ إعداد المرحلة');
$admin->get('/results/transcript/' . $sec . '?term=3&lang=fr');
check((bool) preg_match('/Décision :.*?<b>(Admis|Admise|Redouble|Non déterminée)<\/b>/su', $admin->last), 'القرار بالفرنسية');

echo "== 2-ب (3): الإعداد لكل مرحلة والطباعة الجماعية\n";
$admin->get('/settings');
check(str_contains($admin->last, 'name="transcript_lang_primary"') && str_contains($admin->last, 'name="transcript_lang_secondary"'), 'الإعدادات: لغة الكشف لكل مرحلة');
q("INSERT INTO settings (school_id, setting_key, setting_value) VALUES (?, 'transcript_lang_secondary', 'fr') ON DUPLICATE KEY UPDATE setting_value = 'fr'", [$schoolId]);
$admin->get('/results/transcripts?class_id=' . $secClass . '&term=1');
$pages = substr_count($admin->last, 'class="bulk-page');
check($pages >= 2 && substr_count($admin->last, 'Bulletin de notes — 1er trimestre') === $pages && !str_contains($admin->last, 'بطاقة نتائج'), "كل كشوف القسم ($pages) بالفرنسية");
$admin->get('/results/transcripts?class_id=' . $secClass . '&term=1&lang=bi');
check(substr_count($admin->last, 'بطاقة نتائج الفصل الأول') === $pages && substr_count($admin->last, 'Bulletin de notes — 1er trimestre') === $pages, 'الطباعة الجماعية ثنائية اللغة');
$admin->post('/settings', $settingsForm + ['transcript_lang_primary' => 'ar', 'transcript_lang_secondary' => 'bi']);
check(q("SELECT setting_value v FROM settings WHERE school_id = ? AND setting_key = 'transcript_lang_secondary'", [$schoolId])[0]['v'] === 'bi', 'حفظ لغة الكشف من صفحة الإعدادات');
$admin->post('/settings', $settingsForm + ['transcript_lang_primary' => 'ar', 'transcript_lang_secondary' => 'en']);
check(q("SELECT setting_value v FROM settings WHERE school_id = ? AND setting_key = 'transcript_lang_secondary'", [$schoolId])[0]['v'] === 'bi', 'قيمة غير مسموحة ⇒ رفض');
q("DELETE FROM settings WHERE school_id = ? AND setting_key LIKE 'transcript_lang_%'", [$schoolId]);
