<?php
/**
 * بيانات تدقيق: مدرسة ثانية عبر نموذج التسجيل + 150 تلميذاً في 6 أقسام (3 لكل مدرسة)
 * مع درجات الفصل الأول، ودفعات، وغيابات. يُشغَّل بعد tests/reset.sh (يستدعيه tests/run.sh):
 *   php tests/fixtures/seed.php
 */
declare(strict_types=1);
$c = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$q = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s; };
mt_srand(42);

// المدرسة الثانية: نسخ بنية المدرسة 1 (أقسام ومواد وخطط) بدل المرور بالواجهة
$q("INSERT INTO schools (name, stage, city, phone, status, trial_ends, created_at, activated_at) VALUES ('مدرسة الفلاح الحرة','both','نواذيبو','45112233','active', DATE_ADD(CURDATE(), INTERVAL 20 DAY), NOW(), NOW())");
$b = (int) $pdo->lastInsertId();
$q("INSERT INTO school_years (name, start_year, school_id) SELECT name, start_year, ? FROM school_years WHERE school_id = 1", [$b]);
$yb = (int) $pdo->lastInsertId();
$q("INSERT INTO settings (school_id, setting_key, setting_value) VALUES (?, 'current_year_id', ?), (?, 'monthly_fee', '1200')", [$b, $yb, $b]);
$q("INSERT INTO subjects (school_id, name_ar, name_fr, max_score, coefficient, display_order) SELECT ?, name_ar, name_fr, max_score, coefficient, display_order FROM subjects WHERE school_id = 1", [$b]);
$q("INSERT INTO subject_plans (school_id, level_code, series, subject_id, max_score, coefficient, display_order)
    SELECT ?, sp.level_code, sp.series, s2.id, sp.max_score, sp.coefficient, sp.display_order FROM subject_plans sp
    JOIN subjects s1 ON s1.id = sp.subject_id JOIN subjects s2 ON s2.school_id = ? AND s2.name_ar = s1.name_ar WHERE sp.school_id = 1", [$b, $b]);
$q("INSERT INTO classes (name, school_year_id, school_id, level_code, series) SELECT name, ?, ?, level_code, series FROM classes WHERE school_id = 1", [$yb, $b]);
$q("INSERT INTO users (school_id, username, password_hash, full_name, role_id) VALUES (?, 'falah', ?, 'مدير الفلاح', 1)", [$b, password_hash('Falah2026xx', PASSWORD_DEFAULT)]);

$first = ['محمد', 'أحمد', 'سيدي', 'الشيخ', 'عبد الله', 'إبراهيم', 'المختار', 'يحيى', 'محمد الأمين', 'الحسن'];
$fem = ['فاطمة', 'مريم', 'خديجة', 'عائشة', 'آمنة', 'زينب', 'مريم المختار', 'لالة', 'النها', 'السالكة'];
$fam = ['ولد محمد', 'ولد أحمد', 'ولد سيدي', 'ولد الشيخ', 'ولد عبد الله', 'ولد إبراهيم', 'ولد المختار', 'ولد اباه'];
$pick = static fn(array $a) => $a[mt_rand(0, count($a) - 1)];
$n = 0;
foreach ([[1, ['1AF', '6AF', '1AC']], [$b, ['4AF', '3AC', '1AL']]] as [$sid, $levels]) {
    $year = (int) $q('SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = "current_year_id"', [$sid])->fetchColumn();
    foreach ($levels as $lv) {
        $cls = $q('SELECT * FROM classes WHERE school_id = ? AND level_code = ? ORDER BY id LIMIT 1', [$sid, $lv])->fetch();
        $plan = $q('SELECT subject_id, max_score FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series, "") = ?', [$sid, $lv, (string) $cls['series']])->fetchAll();
        for ($i = 0; $i < 25; $i++, $n++) {
            $g = mt_rand(0, 1) ? 'male' : 'female';
            $name = ($g === 'male' ? $pick($first) : $pick($fem)) . ' ' . ($g === 'male' ? $pick($fam) : str_replace('ولد', 'بنت', $pick($fam)));
            $q('INSERT INTO students (school_id, full_name, gender, birth_date, national_id, school_number, class_id, guardian_name, guardian_phone, registration_date, status)
                VALUES (?,?,?,?,?,?,?,?,?,CURDATE(),"active")',
                [$sid, $name, $g, sprintf('20%02d-%02d-%02d', mt_rand(8, 19), mt_rand(1, 12), mt_rand(1, 28)), $i % 3 ? sprintf('%010d', 1000000000 + $n) : null,
                    5000 + $n, $cls['id'], 'ولي ' . $name, (string) mt_rand(2, 4) . sprintf('%07d', mt_rand(0, 9999999))]);
            $st = (int) $pdo->lastInsertId();
            $primary = str_ends_with($lv, 'AF');
            foreach ($plan as $k => $p) {
                if ($i === 24 && $k === 0) { continue; } // تلميذ ناقص درجة
                foreach ($primary ? ['امتحان'] : ['فرض1', 'فرض2', 'امتحان'] as $ev) {
                    $max = $primary ? (float) $p['max_score'] : 20;
                    $score = $i < 2 ? $max * 0.75 : round(mt_rand(20, 95) / 100 * $max * 2) / 2; // التلميذان 0 و1 متساويان تماماً
                    $q('INSERT INTO Results (school_id, student_id, subject_id, class_id, academic_year_id, term, exam_type, score) VALUES (?,?,?,?,?,?,?,?)',
                        [$sid, $st, $p['subject_id'], $cls['id'], (int) $cls['school_year_id'], 'الأول', $ev, $score]);
                }
            }
            if ($i % 4) {
                $q('INSERT INTO payments (school_id, student_id, amount, period, paid_at, method) VALUES (?,?,?,?,CURDATE(),?)', [$sid, $st, $sid === 1 ? 1500 : 1200, date('Y') . '-10-01', ['cash', 'bankily', 'masrvi'][$i % 3]]);
            }
            if ($i % 5 === 0) {
                $q('INSERT INTO attendance_students (school_id, student_id, date, period, status) VALUES (?,?,CURDATE(),"اليوم كاملاً","absent")', [$sid, $st]);
            }
        }
    }
}
echo "school B id=$b, students added=$n\n";
