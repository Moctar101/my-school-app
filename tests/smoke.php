<?php
/**
 * اختبار شامل من البداية للنهاية عبر HTTP على خادم حقيقي وقاعدة MySQL/MariaDB فارغة.
 *
 *   mysql school < database/schema.sql
 *   php -S 127.0.0.1:8000 tests/router.php &
 *   php tests/smoke.php http://127.0.0.1:8000 test-setup-key-123456
 *
 * يمر على: إعداد المالك ← تسجيل مدرسة ← التفعيل ← المستخدمون ← التلاميذ ← الرسوم (كاملة وجزئية)
 * ← الغياب ← الدرجات والكشوف ← المصاريف والرواتب ← التقارير، ثم يفتح كل صفحة GET ويتأكد من عدم وجود خطأ 500.
 */
declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$setupKey = $argv[2] ?? 'test-setup-key-123456';

require __DIR__ . '/lib/client.php';

$ok = 0;
function check(bool $cond, string $msg): void
{
    global $ok;
    if (!$cond) {
        throw new RuntimeException('FAILED: ' . $msg);
    }
    $ok++;
    echo "  ✓ $msg\n";
}

/** آخر إصدار للقاعدة (Migrator::VERSION) دون تحميل التطبيق */
function schema_latest(): string
{
    preg_match('/const VERSION = (\d+);/', (string) file_get_contents(__DIR__ . '/../app/Core/Migrator.php'), $m);
    return $m[1];
}

function pdo(): PDO
{
    static $pdo;
    $c = (require __DIR__ . '/../app/config/config.php')['db'];
    return $pdo ??= new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
function q(string $sql, array $p = []): array
{
    $s = pdo()->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}

try {
    echo "== إعداد المالك\n";
    $owner = new Client($base);
    $owner->get('/setup');
    $owner->post('/setup', ['setup_key' => $setupKey, 'full_name' => 'مالك المنصة', 'username' => 'owner',
        'password' => 'Platf0rm2026', 'password_confirmation' => 'Platf0rm2026']);
    $owner->get('/login');
    $owner->post('/login', ['school_code' => '', 'username' => 'owner', 'password' => 'Platf0rm2026']);
    check(str_contains((string) $owner->location, '/platform'), 'دخول المالك يوجّه إلى لوحة المنصة');

    echo "== تسجيل مدرسة وتفعيلها\n";
    $admin = new Client($base);
    $admin->get('/register');
    $admin->post('/register', ['school_name' => 'مدرسة النجاح الحرة', 'stage' => 'both', 'city' => 'نواكشوط', 'phone' => '22334455',
        'school_code' => 'najah', 'full_name' => 'محمد المدير', 'username' => 'admin', 'password' => 'Madrasa2026x', 'password_confirmation' => 'Madrasa2026x', 'terms' => '1']);
    $schoolId = (int) q("SELECT id FROM schools WHERE name = 'مدرسة النجاح الحرة'")[0]['id'];
    $sch = q('SELECT status, trial_ends, activated_at FROM schools WHERE id = ?', [$schoolId])[0] ?? [];
    check($schoolId > 0 && $sch['status'] === 'active' && $sch['activated_at'] !== null, 'المدرسة مفعّلة فور التسجيل');
    check($sch['trial_ends'] === date('Y-m-d', strtotime('+14 days')), 'فترة تجريبية 14 يوماً (' . $sch['trial_ends'] . ')');
    $admin->follow();
    check(str_contains($admin->last, 'فترة تجريبية مجانية 14 يوماً'), 'رسالة التسجيل تذكر الفترة التجريبية');
    // المالك يرى التسجيل الجديد ويستطيع إيقافه ثم إعادة تفعيله
    $owner->get('/platform');
    check(str_contains($owner->last, 'مدرسة النجاح الحرة') && str_contains($owner->last, '/suspend'), 'التسجيل الجديد في لوحة المنصة مع زر الإيقاف');
    $owner->post('/platform/schools/' . $schoolId . '/suspend', []);
    check(q('SELECT status FROM schools WHERE id = ?', [$schoolId])[0]['status'] === 'suspended', 'المالك أوقف المدرسة');
    $admin->get('/login');
    $admin->post('/login', ['school_code' => 'najah', 'username' => 'admin', 'password' => 'Madrasa2026x'], 0);
    $admin->get('/', 0);
    check($admin->code === 403, 'مدرسة موقوفة ⇒ لا دخول للوحة (' . $admin->code . ')');
    $owner->post('/platform/schools/' . $schoolId . '/activate', []);
    $sch2 = q('SELECT status, trial_ends FROM schools WHERE id = ?', [$schoolId])[0];
    check($sch2['status'] === 'active' && $sch2['trial_ends'] === $sch['trial_ends'], 'إعادة التفعيل لا تمدد التجربة');

    $admin->get('/');
    check(str_contains($admin->last, 'مدرسة النجاح الحرة'), 'لوحة المدرسة تعمل');

    echo "== المستخدمون\n";
    $admin->get('/users');
    $admin->post('/users', ['username' => 'compta', 'full_name' => 'المحاسب', 'role_id' => '3', 'password' => 'Hisab2026xx']);
    $admin->post('/users', ['username' => 'surv', 'full_name' => 'المراقب', 'role_id' => '2', 'password' => 'Raqib2026xx']);
    check(count(q('SELECT id FROM users WHERE school_id = ?', [$schoolId])) === 3, 'إنشاء محاسب ومراقب');

    echo "== الأقسام والتلاميذ\n";
    $classes = q("SELECT id, name, level_code FROM classes WHERE school_id = ? ORDER BY id", [$schoolId]);
    check(count($classes) >= 12, 'أقسام افتراضية أُنشئت (' . count($classes) . ')');
    $primary = $classes[0];          // 1AF
    $college = null;
    foreach ($classes as $c) {
        if ($c['level_code'] === '1AC') {
            $college = $c;
        }
    }
    $admin->get('/students/create');
    $students = [];
    $names = ['أحمد ولد محمد', 'فاطمة بنت سيدي', 'محمد الأمين ولد أحمد', 'مريم بنت الشيخ'];
    foreach ($names as $i => $n) {
        $cls = $i < 2 ? $primary : $college;
        $admin->post('/students', ['full_name' => $n, 'gender' => $i % 2 ? 'female' : 'male', 'birth_date' => '2015-03-0' . ($i + 1),
            'national_id' => $i === 0 ? '' : '12345678' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'school_number' => (string) (100 + $i),
            'class_id' => (string) $cls['id'], 'guardian_name' => 'الولي ' . $i, 'guardian_relation' => 'father', 'guardian_phone' => '4' . str_pad((string) (6000000 + $i), 7, '0'),
            'guardian2_name' => $i === 1 ? 'الأم ' . $i : '', 'guardian2_phone' => $i === 1 ? '36000001' : '', 'primary_guardian' => $i === 1 ? '2' : '1']);
        $msg = $admin->follow();
        check(!str_contains($msg, 'danger'), "إضافة التلميذ $n $msg");
        $students[] = (int) q('SELECT id FROM students WHERE full_name = ? AND school_id = ?', [$n, $schoolId])[0]['id'];
    }

    $enr = array_column(q('SELECT student_id, id FROM enrollments WHERE school_id = ?', [$schoolId]), 'id', 'student_id');
    check(count($enr) === 4, 'كل تلميذ له تسجيل في السنة الحالية');
    $pg = q('SELECT primary_guardian, guardian2_phone FROM students WHERE id = ?', [$students[1]])[0];
    check((int) $pg['primary_guardian'] === 2 && $pg['guardian2_phone'] === '36000001', 'ولي أمر ثانٍ أساسي محفوظ');

    echo "== الرسوم\n";
    $acc = new Client($base);
    $acc->get('/login');
    $acc->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx']);
    $acc->get('/payments/create?student_id=' . $students[0]);
    preg_match_all('/name="months\[\]" id="m-([\d-]+)"/', $acc->last, $mm);
    $periods = $mm[1];
    check(count($periods) >= 9, 'أشهر السنة الدراسية في نموذج الدفع');
    $acc->post('/payments', ['student_id' => $students[0], 'monthly_fee' => '1500', 'paid_at' => date('Y-m-d'),
        'months' => [$periods[0], $periods[1]], 'method' => 'bankily', 'reference' => 'TX123']);
    check(str_contains((string) $acc->location, '/payments/receipt'), 'دفع شهرين يوجّه إلى الوصل');
    $acc->follow();
    check(str_contains($acc->last, '3,000'), 'الوصل يعرض المجموع 3,000');
    // دفع مكرر لنفس الشهر يجب أن يُرفض بلطف
    $acc->post('/payments', ['student_id' => $students[0], 'monthly_fee' => '1500', 'paid_at' => date('Y-m-d'), 'months' => [$periods[0]]]);
    check(str_contains($acc->follow(), 'danger'), 'رفض دفع شهر مدفوع بالكامل');
    $acc->get('/payments');
    $acc->get('/payments/journal');
    $acc->get('/payments/unpaid');
    $acc->get('/reports/finance');

    echo "== الغياب\n";
    $surv = new Client($base);
    $surv->get('/login');
    $surv->post('/login', ['school_code' => 'najah', 'username' => 'surv', 'password' => 'Raqib2026xx']);
    $surv->get('/attendance/roll?class_id=' . $primary['id']);
    $surv->post('/attendance/roll', ['class_id' => $primary['id'], 'date' => date('Y-m-d'), 'period' => 'day',
        'status' => [$students[0] => 'absent', $students[1] => 'present']]);
    check(count(q('SELECT a.id FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id WHERE e.student_id = ?', [$students[0]])) === 1, 'تسجيل غياب تلميذ');
    $surv->get('/attendance/report?class_id=' . $primary['id']);
    $surv->get('/attendance/notice/' . $students[0]);
    $surv->get('/attendance');

    echo "== الدرجات\n";
    $plan = q('SELECT s.id FROM subject_plans sp JOIN subjects s ON s.id = sp.subject_id WHERE sp.school_id = ? AND sp.level_code = ? ORDER BY sp.display_order', [$schoolId, '1AC']);
    foreach ($plan as $p) {
        foreach (['فرض1', 'فرض2', 'امتحان'] as $ev) {
            $surv->post('/results/entry', ['class_id' => $college['id'], 'subject_id' => $p['id'], 'term' => '1', 'eval' => $ev,
                'score' => [$enr[$students[2]] => '12', $enr[$students[3]] => '15.5']]);
        }
    }
    $surv->get('/results?class_id=' . $college['id']);
    check(str_contains($surv->last, '15.50') || str_contains($surv->last, '15.5'), 'كشف الفصل يعرض المعدل');
    $surv->get('/results?class_id=' . $college['id'] . '&print=1');
    $surv->get('/results/annual?class_id=' . $college['id']);
    $surv->get('/results/transcript/' . $students[3]);
    $surv->get('/results/transcript/' . $students[0]);

    echo "== المالية: مصاريف وموظفون ورواتب\n";
    $admin->get('/employees');
    $admin->post('/employees', ['full_name' => 'الأستاذ سيدي', 'phone' => '36123456', 'role' => 'teacher', 'status' => 'active',
        'salary_type' => 'monthly', 'salary_amount' => '20000']);
    $emp = (int) q('SELECT id FROM employees WHERE school_id = ?', [$schoolId])[0]['id'];
    $acc->get('/salaries');
    $acc->post('/salaries', ['employee_id' => $emp, 'salary_type' => 'monthly', 'amount' => '20000', 'date' => date('Y-m-d')]);
    $acc->get('/expenses');
    $acc->post('/expenses', ['amount' => '5000', 'date' => date('Y-m-d'), 'category' => 'كهرباء', 'note' => 'فاتورة صوملك']);
    $admin->get('/attendance/staff');
    $admin->post('/attendance/staff', ['date' => date('Y-m-d'), 'status' => [$emp => 'absent']]);

    echo "== الإعدادات\n";
    $admin->get('/settings');
    $admin->post('/settings', ['school_name' => 'مدرسة النجاح الحرة', 'stage' => 'both', 'school_phone' => '22334455',
        'year_start_month' => '10', 'year_months_count' => '9', 'monthly_fee' => '1500', 'late_day' => '5', 'grade_scale' => '20',
        'secondary_pass' => '10', 'comp_weight' => '2']);
    check(str_contains($admin->follow(), 'success'), 'حفظ الإعدادات');

    echo "== فتح كل الصفحات\n";
    $pages = ['/', '/students', '/students/' . $students[0], '/students/' . $students[0] . '/edit', '/students/print', '/classes', '/subjects',
        '/attendance', '/attendance/roll', '/attendance/report', '/attendance/staff', '/attendance/staff?print=1', '/attendance/report?print=1',
        '/results', '/results/entry', '/results/annual', '/payments', '/payments/journal', '/payments/unpaid', '/payments/unpaid?print=1',
        '/payments/create', '/expenses', '/salaries', '/employees', '/reports/finance', '/reports/finance?print=1', '/users', '/settings',
        '/audit', '/subscription', '/profile'];
    foreach ($pages as $p) {
        $admin->get($p);
    }
    check(true, count($pages) . ' صفحة للمدير بلا أخطاء');
    foreach (['/platform', '/platform/schools', '/platform/schools/' . $schoolId, '/platform/subscriptions', '/platform/users',
                 '/platform/settings', '/platform/logs', '/platform/audit'] as $p) {
        $owner->get($p);
    }
    check(true, 'صفحات المالك بلا أخطاء');
    $acc->get('/results', 403);
    $surv->get('/payments', 403);
    check(true, 'الصلاحيات: المحاسب لا يرى الدرجات والمراقب لا يرى الرسوم');

    // ملحقات الاختبار (تضيفها الإصدارات اللاحقة)
    foreach (glob(__DIR__ . '/smoke.d/*.php') ?: [] as $f) {
        require $f;
    }

    echo "\nOK: $ok checks passed\n";
} catch (Throwable $e) {
    echo "\n" . $e->getMessage() . "\n";
    exit(1);
}
