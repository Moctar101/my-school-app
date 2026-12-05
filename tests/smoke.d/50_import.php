<?php
/**
 * المرحلة 2-أ (2-2): استيراد التلاميذ والموظفين.
 *  - 500 تلميذ من CSV بترميز Windows-1256 وفاصل «;» (كما يحفظه Excel العربي)، مع أخطاء ومكررين وقسم غير معروف.
 *  - موظفون من XLSX فيه sharedStrings وأرقام وتواريخ Excel، عبر المسار بدون JavaScript.
 * يُستدعى من tests/smoke.php (المتغيرات: $admin $acc $surv $schoolId $base $primary $college).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../app/Core/Spreadsheet.php';

echo "== 2-2: القوالب\n";
$admin->get('/students/import');
check(str_contains($admin->last, 'قالب Excel') && str_contains($admin->last, 'قالب CSV'), 'صفحة الاستيراد مع القالبين');
$csvTpl = $admin->get('/students/import/template?format=csv');
check(str_starts_with($csvTpl, "\xEF\xBB\xBF") && str_contains($csvTpl, 'الاسم الكامل *') && str_contains($csvTpl, 'هاتف ولي الأمر'), 'قالب CSV بعناوين عربية (UTF-8 BOM)');
$tmpX = tempnam(sys_get_temp_dir(), 'tpl');
file_put_contents($tmpX, $admin->get('/students/import/template?format=xlsx'));
$tplRows = App\Core\Spreadsheet::readXlsx($tmpX);
check($tplRows[0][0] === 'الاسم الكامل *' && $tplRows[0][5] === 'القسم *', 'قالب Excel يُقرأ وعناوينه صحيحة');
$zip = new ZipArchive();
$zip->open($tmpX);
$sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
check(str_contains($sheet, 'rightToLeft="1"') && str_contains($sheet, 'dataValidation') && $zip->locateName('xl/worksheets/sheet2.xml') !== false,
    'القالب: ورقة من اليمين، قوائم منسدلة، وورقة الأقسام');
$zip->close();

echo "== 2-2: 500 تلميذ من CSV بترميز Windows-1256\n";
$cls = q('SELECT id, name, level_code FROM classes WHERE school_id = ? AND school_year_id = (SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = "current_year_id") ORDER BY id', [$schoolId, $schoolId]);
// رمز المستوى يُربط تلقائياً فقط إن كان للمستوى قسم واحد في السنة
$levelCount = array_count_values(array_column($cls, 'level_code'));
$m = ['محمد', 'أحمد', 'سيدي', 'الشيخ', 'عبد الله', 'إبراهيم', 'يحيى', 'الحسن'];
$f = ['فاطمة', 'مريم', 'خديجة', 'عائشة', 'آمنة', 'زينب', 'لالة', 'النها'];
$fam = ['ولد محمد', 'ولد أحمد', 'ولد سيدي', 'ولد الشيخ', 'ولد اباه', 'ولد الطالب'];
$lines = [['الاسم الكامل', 'الجنس', 'تاريخ الميلاد', 'الرقم الوطني', 'القسم', 'اسم ولي الأمر', 'صلة ولي الأمر', 'هاتف ولي الأمر', 'هاتف الأم']];
for ($i = 0; $i < 500; $i++) {
    $male = $i % 2 === 0;
    $name = ($male ? $m[$i % 8] : $f[$i % 8]) . ' ' . ($male ? $fam[intdiv($i, 8) % 6] : str_replace('ولد', 'بنت', $fam[intdiv($i, 8) % 6])) . ' ' . $i;
    $c = $cls[$i % count($cls)];
    $lines[] = [$name, $male ? 'ذكر' : 'أنثى', sprintf('%02d/%02d/%04d', $i % 28 + 1, $i % 12 + 1, 2010 + $i % 8), sprintf('%010d', 3000000000 + $i),
        $i % 3 === 0 && $levelCount[$c['level_code']] === 1 ? $c['level_code'] : $c['name'], 'ولي ' . $name, $i % 5 ? 'الأب' : 'الأم', '4' . sprintf('%07d', 1000000 + $i), $i % 4 ? '' : '3' . sprintf('%07d', 2000000 + $i)];
}
// حالات خاصة: خطأ جنس، تاريخ خاطئ، رقم وطني مكرر داخل الملف، تلميذ موجود (الاسم + الميلاد)، قسم غير معروف، سطر فارغ
$lines[] = ['خطأ في الجنس', 'ولدان', '2014-01-01', '', $cls[0]['name'], '', '', '', ''];
$lines[] = ['تاريخ خاطئ', 'ذكر', '31/31/2014', '', $cls[0]['name'], '', '', '', ''];
$lines[] = ['مكرر في الملف', 'ذكر', '2014-01-01', sprintf('%010d', 3000000000), $cls[0]['name'], '', '', '', ''];
$lines[] = ['مريم بنت الشيخ', 'أنثى', '2015-03-04', '', $cls[0]['name'], '', '', '', ''];
$lines[] = [';;;;;;;;'];
foreach (range(1, 3) as $k) {
    $lines[] = ['تلميذ قسم مجهول ' . $k, 'ذكر', '', '', 'قسم الأحلام', '', '', '', ''];
}
$csv = '';
foreach ($lines as $l) {
    $csv .= implode(';', array_map(static fn($v) => str_contains((string) $v, ';') ? '' : $v, $l)) . "\r\n";
}
$file = tempnam(sys_get_temp_dir(), 'imp');
file_put_contents($file, iconv('UTF-8', 'CP1256', $csv));
check(!mb_check_encoding((string) file_get_contents($file), 'UTF-8'), 'الملف فعلاً بترميز Windows-1256 (' . round(filesize($file) / 1024) . ' ك.ب)');
$before = (int) q('SELECT COUNT(*) AS n FROM students WHERE school_id = ?', [$schoolId])[0]['n'];
$admin->get('/students/import');
$admin->upload('/students/import', [], 'file', $file, 'talamidh.csv');
$token = (string) (parse_url((string) $admin->location, PHP_URL_QUERY) ? explode('t=', (string) $admin->location)[1] : '');
$admin->follow();
check($token !== '' && str_contains($admin->last, 'Windows-1256'), 'المعاينة: الترميز مكتشف ومحوَّل');
check(str_contains($admin->last, 'قسم الأحلام') && str_contains($admin->last, 'غير معروف'), 'القسم غير المعروف يُطلب ربطه');
check(str_contains($admin->last, 'الجنس: اكتب') && str_contains($admin->last, 'تاريخ الميلاد غير مفهوم'), 'أخطاء كل سطر ظاهرة');
check(str_contains($admin->last, 'مكرر في الملف (السطر 2)') && str_contains($admin->last, 'موجود مسبقاً: مريم بنت الشيخ'), 'المكررون: داخل الملف ومع القاعدة');
check(q('SELECT COUNT(*) AS n FROM students WHERE school_id = ?', [$schoolId])[0]['n'] == $before, 'لا شيء يُحفظ قبل التأكيد');
$r = $admin->postJson('/students/import/run', ['t' => $token], 422);
check(str_contains($r['error'] ?? '', 'اربط'), 'الاستيراد ممنوع قبل ربط القسم المجهول');
preg_match('/<label class="form-label" for="map(\d+)">قسم الأحلام/u', $admin->last, $mm);
$admin->post('/students/import/map', ['t' => $token, 'map' => [(int) $mm[1] => 'skip']]);
$admin->follow();
check(str_contains($admin->last, 'استيراد 500 تلميذ'), 'بعد الربط: 500 سطر جاهز');

$requests = 0;
$maxT = 0.0;
do {
    $t0 = microtime(true);
    $r = $admin->postJson('/students/import/run', ['t' => $token]);
    $maxT = max($maxT, microtime(true) - $t0);
    $requests++;
} while (!($r['finished'] ?? true) && $requests < 20);
check($r['finished'] && $r['inserted'] === 500 && $requests === (int) ceil($r['total'] / 100), "500 تلميذ (من {$r['total']} سطراً) في {$requests} دفعات (أطول دفعة " . round($maxT, 2) . ' ث)');
$after = (int) q('SELECT COUNT(*) AS n FROM students WHERE school_id = ?', [$schoolId])[0]['n'];
check($after === $before + 500, 'عدد التلاميذ زاد 500 بالضبط');
$s = q("SELECT s.*, e.class_id FROM students s JOIN enrollments e ON e.student_id = s.id WHERE s.national_id = ?", [sprintf('%010d', 3000000004)])[0];
check($s['full_name'] === 'عبد الله ولد محمد 4' && $s['birth_date'] === '2014-05-05' && $s['guardian_relation'] === 'father', 'الأسماء العربية والتاريخ والصلة محوّلة بدقة');
$byCode = q("SELECT e.class_id FROM students s JOIN enrollments e ON e.student_id = s.id WHERE s.national_id = ?", [sprintf('%010d', 3000000000)])[0];
check((int) $byCode['class_id'] === (int) $cls[0]['id'], 'رمز المستوى (' . $cls[0]['level_code'] . ') رُبط بقسمه تلقائياً');
check((int) q('SELECT COUNT(*) AS n FROM students WHERE school_id = ? AND guardian2_phone IS NOT NULL AND national_id LIKE "30000%"', [$schoolId])[0]['n'] === 125, 'هاتف الأم يُحفظ وليّاً ثانياً');
check((int) q('SELECT COUNT(DISTINCT school_number) AS n FROM students WHERE school_id = ?', [$schoolId])[0]['n'] === $after, 'أرقام مدرسية تلقائية فريدة');
check(q("SELECT COUNT(*) AS n FROM students WHERE full_name LIKE 'تلميذ قسم مجهول%'")[0]['n'] == 0, 'أسطر القسم المتجاهَل لم تُستورد');
$r = $admin->postJson('/students/import/run', ['t' => $token]);
check((int) q('SELECT COUNT(*) AS n FROM students WHERE school_id = ?', [$schoolId])[0]['n'] === $after, 'إعادة إرسال عملية منتهية لا تكرر الإدراج');
check(str_contains((string) q("SELECT details FROM audit_log WHERE action = 'import' ORDER BY id DESC LIMIT 1")[0]['details'], '"inserted":500'), 'الاستيراد مسجل في سجل العمليات');

echo "== 2-2: الصلاحيات\n";
$surv->get('/students/import');
check(str_contains($surv->last, 'رفع ومعاينة'), 'المراقب يستورد التلاميذ');
$surv->get('/students/import?t=' . $token, 0);
$surv->follow();
check(str_contains($surv->last, 'انتهت صلاحية'), 'عملية استيراد مستخدم آخر غير متاحة');
$surv->get('/employees/import', 403);
$acc->get('/students/import', 403);
check(true, 'المحاسب لا يستورد التلاميذ والمراقب لا يستورد الموظفين (403)');

echo "== 2-2: موظفون من XLSX (بلا JavaScript)\n";
$x = tempnam(sys_get_temp_dir(), 'emp') . '.xlsx';
$z = new ZipArchive();
$z->open($x, ZipArchive::CREATE);
$z->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
$z->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="الموظفون" sheetId="1" r:id="rId7"/></sheets></workbook>');
$z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId7" Type="worksheet" Target="worksheets/data.xml"/></Relationships>');
$strings = ['الاسم', 'الوظيفة', 'الهاتف', 'الراتب', 'تاريخ التوظيف', 'التخصص', 'أستاذ', 'حارس', 'الرياضيات'];
$z->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . implode('', array_map(static fn($s) => '<si><r><t>' . $s . '</t></r></si>', $strings)) . '</sst>');
$rowsXml = '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c><c r="E1" t="s"><v>4</v></c><c r="F1" t="s"><v>5</v></c></row>';
for ($i = 0; $i < 20; $i++) {
    $rn = $i + 3;   // سطر فارغ بعد العناوين (يحدث في ملفات حقيقية)
    $rowsXml .= '<row r="' . $rn . '"><c r="A' . $rn . '" t="inlineStr"><is><t>موظف رقم ' . $i . '</t></is></c><c r="B' . $rn . '" t="s"><v>' . ($i < 15 ? 6 : 7) . '</v></c>'
        . '<c r="C' . $rn . '"><v>' . (36100000 + $i) . '</v></c><c r="D' . $rn . '"><v>2.5E4</v></c><c r="E' . $rn . '"><v>45200</v></c>'
        . ($i < 15 ? '<c r="F' . $rn . '" t="s"><v>8</v></c>' : '') . '</row>';
}
$z->addFromString('xl/worksheets/data.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $rowsXml . '</sheetData></worksheet>');
$z->close();
$empBefore = (int) q('SELECT COUNT(*) AS n FROM employees WHERE school_id = ?', [$schoolId])[0]['n'];
$admin->get('/employees/import');
$admin->upload('/employees/import', [], 'file', $x, 'muwazzafin.xlsx');
$tok = explode('t=', (string) $admin->location)[1] ?? '';
$admin->follow();
check(str_contains($admin->last, 'ملف Excel') && str_contains($admin->last, 'استيراد 20 موظف'), 'XLSX مقروء: 20 موظفاً جاهزاً');
$n = 0;
do {
    $admin->post('/employees/import/run', ['t' => $tok]);   // بدون JavaScript: طلب ثم تحويل لصفحة التقدم
    $admin->follow();
} while (!str_contains($admin->last, 'انتهى الاستيراد') && ++$n < 5);
$e = q("SELECT * FROM employees WHERE school_id = ? AND full_name = 'موظف رقم 3'", [$schoolId])[0] ?? [];
check(($e['phone'] ?? '') === '36100003' && (float) $e['salary_amount'] === 25000.0 && $e['hire_date'] === '2023-10-01'
    && $e['role'] === 'teacher' && $e['specialty'] === 'الرياضيات', 'الهاتف والراتب (2.5E4) وتاريخ Excel (45200) والوظيفة صحيحة');
check((int) q('SELECT COUNT(*) AS n FROM employees WHERE school_id = ?', [$schoolId])[0]['n'] === $empBefore + 20
    && q("SELECT role FROM employees WHERE full_name = 'موظف رقم 17'")[0]['role'] === 'staff', '20 موظفاً (حارس ⇒ عامل)');
$admin->upload('/employees/import', [], 'file', $x, 'muwazzafin.xlsx');
$admin->follow();
check(str_contains($admin->last, 'موجود مسبقاً: موظف رقم 0') && str_contains($admin->last, 'استيراد 0 موظف'), 'رفع الملف مرة ثانية ⇒ كلهم مكررون');
// ملف xls قديم وملف فارغ
$bad = tempnam(sys_get_temp_dir(), 'xls');
file_put_contents($bad, "\xD0\xCF\x11\xE0" . str_repeat("\0", 100));
$admin->upload('/students/import', [], 'file', $bad, 'old.xls');
$admin->follow();
check(str_contains($admin->last, 'xls) غير مدعومة'), 'ملف xls القديم: رسالة واضحة');
