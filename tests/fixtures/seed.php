<?php
/**
 * بيانات تدقيق: المدرسة الثانية (falah) + 150 تلميذاً في 6 أقسام (3 لكل مدرسة)
 * مع درجات الفصل الأول، ودفعات، وغيابات. يُشغَّل بعد tests/reset.sh (يستدعيه tests/run.sh):
 *   php tests/fixtures/seed.php
 */
declare(strict_types=1);
$c = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$q = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s; };
mt_srand(42);

// المدرسة الثانية «falah» (سجّلها tests/smoke.d/30_structure.php عبر النموذج): نستبدل بنيتها بنسخة من بنية المدرسة 1
$b = (int) $q("SELECT id FROM schools WHERE code = 'falah'")->fetchColumn();
if (!$b) {
    throw new RuntimeException('شغّل tests/reset.sh أولاً (ينشئ المدرسة falah).');
}
$q("UPDATE schools SET name = 'مدرسة الفلاح الحرة', stage = 'both', city = 'نواذيبو', trial_ends = DATE_ADD(CURDATE(), INTERVAL 20 DAY) WHERE id = ?", [$b]);
foreach (['grade_log', 'results', 'attendance_students', 'payments', 'teacher_assignments', 'enrollments', 'students',
          'subject_plans', 'classes', 'subjects', 'school_years'] as $t) {
    $q("DELETE FROM $t WHERE school_id = ?", [$b]);
}
$q("INSERT INTO school_years (name, start_year, school_id) SELECT name, start_year, ? FROM school_years WHERE school_id = 1
    AND id = (SELECT setting_value FROM settings WHERE school_id = 1 AND setting_key = 'current_year_id')", [$b]);
$yb = (int) $pdo->lastInsertId();
$q("REPLACE INTO settings (school_id, setting_key, setting_value) VALUES (?, 'current_year_id', ?), (?, 'monthly_fee', '1200')", [$b, $yb, $b]);
$q("INSERT INTO subjects (school_id, name_ar, name_fr, max_score, coefficient, display_order) SELECT ?, name_ar, name_fr, max_score, coefficient, display_order FROM subjects WHERE school_id = 1", [$b]);
$q("INSERT INTO subject_plans (school_id, level_code, series, subject_id, max_score, coefficient, display_order)
    SELECT ?, sp.level_code, sp.series, s2.id, sp.max_score, sp.coefficient, sp.display_order FROM subject_plans sp
    JOIN subjects s1 ON s1.id = sp.subject_id JOIN subjects s2 ON s2.school_id = ? AND s2.name_ar = s1.name_ar WHERE sp.school_id = 1", [$b, $b]);
$q("INSERT INTO classes (name, school_year_id, school_id, level_code, series) SELECT c.name, ?, ?, c.level_code, c.series FROM classes c
    WHERE c.school_id = 1 AND c.school_year_id = (SELECT setting_value FROM settings WHERE school_id = 1 AND setting_key = 'current_year_id')", [$yb, $b]);

$first = ['محمد', 'أحمد', 'سيدي', 'الشيخ', 'عبد الله', 'إبراهيم', 'المختار', 'يحيى', 'محمد الأمين', 'الحسن'];
$fem = ['فاطمة', 'مريم', 'خديجة', 'عائشة', 'آمنة', 'زينب', 'مريم المختار', 'لالة', 'النها', 'السالكة'];
$fam = ['ولد محمد', 'ولد أحمد', 'ولد سيدي', 'ولد الشيخ', 'ولد عبد الله', 'ولد إبراهيم', 'ولد المختار', 'ولد اباه'];
$pick = static fn(array $a) => $a[mt_rand(0, count($a) - 1)];
$n = 0;
foreach ([[1, ['1AF', '6AF', '1AC']], [$b, ['4AF', '3AC', '1AL']]] as [$sid, $levels]) {
    $year = (int) $q('SELECT setting_value FROM settings WHERE school_id = ? AND setting_key = "current_year_id"', [$sid])->fetchColumn();
    foreach ($levels as $lv) {
        $cls = $q('SELECT * FROM classes WHERE school_id = ? AND school_year_id = ? AND level_code = ? ORDER BY id LIMIT 1', [$sid, $year, $lv])->fetch();
        $plan = $q('SELECT subject_id, max_score FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series, "") = ?', [$sid, $lv, (string) $cls['series']])->fetchAll();
        for ($i = 0; $i < 25; $i++, $n++) {
            $g = mt_rand(0, 1) ? 'male' : 'female';
            $name = ($g === 'male' ? $pick($first) : $pick($fem)) . ' ' . ($g === 'male' ? $pick($fam) : str_replace('ولد', 'بنت', $pick($fam)));
            $q('INSERT INTO students (school_id, full_name, gender, birth_date, national_id, school_number, guardian_name, guardian_phone, registration_date)
                VALUES (?,?,?,?,?,?,?,?,CURDATE())',
                [$sid, $name, $g, sprintf('20%02d-%02d-%02d', mt_rand(8, 19), mt_rand(1, 12), mt_rand(1, 28)), $i % 3 ? sprintf('%010d', 1000000000 + $n) : null,
                    5000 + $n, 'ولي ' . $name, (string) mt_rand(2, 4) . sprintf('%07d', mt_rand(0, 9999999))]);
            $stu = (int) $pdo->lastInsertId();
            $q('INSERT INTO enrollments (school_id, student_id, school_year_id, class_id) VALUES (?,?,?,?)', [$sid, $stu, $year, $cls['id']]);
            $st = (int) $pdo->lastInsertId();   // التسجيل: إليه ترتبط الدرجات والدفعات والغياب
            $primary = str_ends_with($lv, 'AF');
            foreach ($plan as $k => $p) {
                if ($i === 24 && $k === 0) { continue; } // تلميذ ناقص درجة
                foreach ($primary ? ['امتحان'] : ['فرض1', 'فرض2', 'امتحان'] as $ev) {
                    $max = $primary ? (float) $p['max_score'] : 20;
                    $score = $i < 2 ? $max * 0.75 : round(mt_rand(20, 95) / 100 * $max * 2) / 2; // التلميذان 0 و1 متساويان تماماً
                    $q('INSERT INTO results (school_id, enrollment_id, subject_id, term, exam_type, score) VALUES (?,?,?,1,?,?)',
                        [$sid, $st, $p['subject_id'], $ev, $score]);
                }
            }
            if ($i % 4) {
                $q('INSERT INTO payments (school_id, enrollment_id, amount, period, paid_at, method) VALUES (?,?,?,?,CURDATE(),?)', [$sid, $st, $sid === 1 ? 1500 : 1200, date('Y') . '-10-01', ['cash', 'bankily', 'masrvi'][$i % 3]]);
            }
            if ($i % 5 === 0) {
                $q('INSERT INTO attendance_students (school_id, enrollment_id, date, period, status) VALUES (?,?,CURDATE(),"اليوم كاملاً","absent")', [$sid, $st]);
            }
        }
    }
}
echo "school B id=$b, students added=$n\n";
