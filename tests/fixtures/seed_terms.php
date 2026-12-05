<?php
/**
 * يضيف درجات الفصلين الثاني والثالث لأقسام المدرسة 2 (المدرسة 1 تبقى بفصل واحد).
 * حالات: آخر تلميذ في كل قسم بلا الفصل الثالث كلياً، وأوزان الفصول في المدرسة 2 = 1/1/2. يُشغَّل بعد seed.php.
 *   php tests/fixtures/seed_terms.php
 */
declare(strict_types=1);
mt_srand(7);
$c = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DELETE FROM Results WHERE school_id = 2 AND term IN ('الثاني','الثالث')");
$ins = $pdo->prepare('INSERT INTO Results (school_id, student_id, subject_id, class_id, academic_year_id, term, exam_type, score) VALUES (2,?,?,?,?,?,?,?)');
$n = 0;
foreach ($pdo->query("SELECT DISTINCT c.* FROM classes c JOIN students s ON s.class_id = c.id WHERE c.school_id = 2")->fetchAll(PDO::FETCH_ASSOC) as $cls) {
    $plan = $pdo->prepare('SELECT subject_id, max_score FROM subject_plans WHERE school_id = 2 AND level_code = ? AND COALESCE(series, "") = ?');
    $plan->execute([$cls['level_code'], (string) $cls['series']]);
    $plan = $plan->fetchAll(PDO::FETCH_ASSOC);
    $st = $pdo->prepare('SELECT id FROM students WHERE class_id = ? ORDER BY id');
    $st->execute([$cls['id']]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    $primary = str_ends_with((string) $cls['level_code'], 'AF');
    foreach ($ids as $i => $sid) {
        foreach (['الثاني', 'الثالث'] as $term) {
            if ($term === 'الثالث' && $i === count($ids) - 1) { continue; } // آخر تلميذ: فصل ثالث مفقود
            foreach ($plan as $p) {
                foreach ($primary ? ['امتحان'] : ['فرض1', 'فرض2', 'امتحان'] as $ev) {
                    $max = $primary ? (float) $p['max_score'] : 20;
                    $score = $i < 2 ? $max * 0.75 : round(mt_rand(25, 95) / 100 * $max * 2) / 2;
                    $ins->execute([$sid, $p['subject_id'], $cls['id'], $cls['school_year_id'], $term, $ev, $score]);
                    $n++;
                }
            }
        }
    }
}
// أوزان الفصول للمدرسة 2: الفصل الثالث مضاعف (المدرسة 1 تبقى على الافتراضي 1/1/1)
$pdo->exec("REPLACE INTO settings (school_id, setting_key, setting_value) VALUES (2,'term_w1','1'),(2,'term_w2','1'),(2,'term_w3','2')");
echo "inserted $n results; school 2 term weights 1/1/2\n";
