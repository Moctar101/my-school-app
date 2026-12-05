<?php
/**
 * اختبار الترقية التلقائية (Migrator) على قاعدة بمخطط الإصدار 4 كما على الموقع الحي، وفيها بيانات.
 * ⚠️ يمسح قاعدة الاختبار ثم يعيد بناءها: tests/run.sh يشغّله قبل reset.sh.
 *   php tests/migrate.php
 */
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
define('MIGRATE_IN_CLI', true);
$c = (require BASE_PATH . '/app/config/config.php')['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$ok = 0;
$fail = 0;
function check(bool $cond, string $msg): void
{
    global $ok, $fail;
    $cond ? $ok++ : $fail++;
    echo ($cond ? '  ✓ ' : 'FAIL: ') . $msg . "\n";
}

// 1) قاعدة الإصدار 4 + بيانات
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $pdo->exec("DROP TABLE `$t`");
}
$pdo->exec((string) file_get_contents(__DIR__ . '/fixtures/schema_v4.sql'));
$pdo->exec("INSERT INTO schools (id, name, status, trial_ends) VALUES (1, 'مدرسة', 'active', DATE_ADD(CURDATE(), INTERVAL 10 DAY))");
$pdo->exec("INSERT INTO school_years (id, name, school_id) VALUES (1, '2026-2027', 1)");
$pdo->exec("INSERT INTO classes (id, name, school_year_id, school_id) VALUES (1, 'قسم', 1, 1)");
$pdo->exec("INSERT INTO students (id, school_id, full_name, gender, school_number, class_id) VALUES (1, 1, 'أ', 'male', 1, 1), (2, 1, 'ب', 'female', 2, 1)");
$seed = static function () use ($pdo): void {
    $pdo->exec('DELETE FROM attendance_students');
    // تكرارات كما قد تحدث بنقرتين متزامنتين: (تلميذ، تاريخ، فترة) نفسها
    $pdo->exec("INSERT INTO attendance_students (id, school_id, student_id, date, period, status, note, created_at) VALUES
        (1, 1, 1, '2026-11-02', 'اليوم كاملاً', 'absent', NULL, '2026-11-02 08:00:00'),
        (2, 1, 1, '2026-11-02', 'اليوم كاملاً', 'absent', 'مكرر', '2026-11-02 08:00:01'),
        (3, 1, 1, '2026-11-02', 'اليوم كاملاً', 'late',   'آخر تسجيل', '2026-11-02 08:05:00'),
        (4, 1, 1, '2026-11-02', 'الحصة 1',      'absent', NULL, '2026-11-02 08:00:00'),
        (5, 1, 2, '2026-11-02', 'اليوم كاملاً', 'absent', NULL, '2026-11-02 08:00:00'),
        (6, 1, 2, '2026-11-03', NULL,           'absent', NULL, '2026-11-03 08:00:00'),
        (7, 1, 2, '2026-11-03', NULL,           'absent', NULL, '2026-11-03 08:00:02')");
};
$seed();
check(true, 'قاعدة الإصدار 4 مع 7 غيابات منها 3 مكررة');

// 2) تشغيل الترقية كما يحدث عند أول زيارة بعد الرفع
$run = static function (): void {
    @unlink(BASE_PATH . '/storage/cache/schema_version');
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['HTTP_HOST'] = 'cli';
    static $booted = false;
    if (!$booted) {
        $booted = true;
        ob_start();
        require BASE_PATH . '/app/bootstrap.php';   // يستدعي Migrator::ensure()
        ob_end_clean();
    } else {
        App\Core\Migrator::ensure();
    }
};
$run();
$has = static fn(string $sql) => (int) $pdo->query($sql)->fetchColumn() > 0;
check(trim((string) @file_get_contents(BASE_PATH . '/storage/cache/schema_version')) === (string) App\Core\Migrator::VERSION, 'رقم الإصدار حُفظ: ' . App\Core\Migrator::VERSION);
check($has("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'grade_log'"), 'جدول grade_log أُنشئ');
check((int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() === 2, 'بيانات التلاميذ سليمة');

$extra = glob(__DIR__ . '/migrate.d/*.php') ?: [];
foreach ($extra as $f) {
    require $f;
}

// 3) تشغيل ثانٍ: لا شيء يتغير ولا خطأ (آمن للتكرار)
$run();
check(true, 'تشغيل الترقية مرة ثانية بلا أخطاء');
echo "migrate: ok=$ok fail=$fail\n";
exit($fail ? 1 : 0);
