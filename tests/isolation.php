<?php
/**
 * العزل بين المدارس + الصلاحيات + حالات الاشتراك، عبر HTTP حقيقي.
 * يُشغَّل بعد tests/fixtures/seed.php (tests/run.sh يفعل ذلك):
 *   php tests/isolation.php http://127.0.0.1:8000
 *
 * 1) مدير المدرسة 2 (falah) يطلب معرّفات المدرسة 1 (GET + POST) ⇒ لا بيانات ولا تعديل (بصمة 17 جدولاً).
 * 2) المراقب والمحاسب على صفحات خارج صلاحياتهم ⇒ 403.
 * 3) اشتراك منتهٍ منذ 10 أيام ⇒ قراءة وتصدير فقط. منذ 40 يوماً ⇒ قفل تام. ثم تُعاد المدرسة كما كانت.
 */
declare(strict_types=1);
require __DIR__ . '/lib/client.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$c = (require __DIR__ . '/../app/config/config.php')['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$ok = 0;
$fail = 0;
function check(bool $cond, string $msg): void
{
    global $ok, $fail;
    if ($cond) {
        $ok++;
    } else {
        $fail++;
        echo "FAIL: $msg\n";
    }
}
function login(string $base, string $u, string $p, string $code = 'najah'): Client
{
    $cl = new Client($base);
    $cl->get('/login');
    $cl->post('/login', ['school_code' => $code, 'username' => $u, 'password' => $p], 0);
    if ($cl->code !== 302) {
        throw new RuntimeException("login $u failed ({$cl->code})");
    }
    $cl->get('/', 0);
    return $cl;
}
$tables = ['students', 'classes', 'payments', 'expenses', 'salaries', 'employees', 'users', 'subjects', 'subject_plans',
    'attendance_students', 'school_years', 'results', 'enrollments', 'grade_log', 'teacher_assignments', 'expense_categories'];
$fingerprint = function (int $school) use ($pdo, $tables): array {
    $o = [];
    foreach ($tables as $t) {
        $cols = implode(',', array_map(static fn($col) => "IFNULL(`$col`,'')",
            array_column($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC), 'Field')));
        $o[$t] = implode('/', $pdo->query("SELECT COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS('|',$cols))),0) FROM `$t` WHERE school_id=$school")->fetch(PDO::FETCH_NUM));
    }
    return $o;
};
$one = fn(string $sql) => $pdo->query($sql)->fetchColumn();

// معرّفات حقيقية من المدرسة 1
$s1 = (int) $one('SELECT MIN(id) FROM students WHERE school_id = 1');
$secret = (string) $one("SELECT full_name FROM students WHERE id = $s1");
$cls1 = (int) $one('SELECT MIN(class_id) FROM enrollments WHERE school_id = 1');
$enr1 = (int) $one("SELECT MIN(id) FROM enrollments WHERE student_id = $s1");
$pay1 = (int) $one('SELECT MIN(id) FROM payments WHERE school_id = 1');
$exp1 = (int) $one('SELECT COALESCE(MIN(id), 0) FROM expenses WHERE school_id = 1');
$sal1 = (int) $one('SELECT COALESCE(MIN(id), 0) FROM salaries WHERE school_id = 1');
$emp1 = (int) $one('SELECT COALESCE(MIN(id), 0) FROM employees WHERE school_id = 1');
$usr1 = (int) $one('SELECT MIN(id) FROM users WHERE school_id = 1');
$sub1 = (int) $one('SELECT MIN(id) FROM subjects WHERE school_id = 1');
$plan1 = (int) $one('SELECT MIN(id) FROM subject_plans WHERE school_id = 1');
$att1 = (int) $one('SELECT COALESCE(MIN(id), 0) FROM attendance_students WHERE school_id = 1');
$year1 = (int) $one('SELECT MIN(id) FROM school_years WHERE school_id = 1');
$t1 = 1;

echo "== العزل بين المدارس\n";
$before = $fingerprint(1);
$f = login($base, 'admin', 'Falah2026xx', 'falah');
$direct = ["/students/$s1", "/students/$s1/edit", "/students/$s1/statement", "/students/$s1/photo", "/results/transcript/$s1",
    "/attendance/notice/$s1", "/api/students/$s1/paid", "/payments/$pay1/edit", "/payments/receipt?ids=$pay1",
    "/expenses/$exp1/receipt", "/salaries/$sal1/receipt"];
foreach ($direct as $g) {
    $body = $f->get($g, 0);
    check($f->code === 404, "GET $g ⇒ {$f->code} (المتوقع 404)");
    check(!str_contains($body, $secret), "GET $g لا يكشف اسم تلميذ من المدرسة 1");
}
foreach (["/results?class_id=$cls1&term=$t1", "/results/annual?class_id=$cls1", "/results/entry?class_id=$cls1&term=$t1",
             "/payments?class_id=$cls1", "/payments/unpaid?class_id=$cls1", "/attendance/roll?class_id=$cls1",
             "/attendance/report?class_id=$cls1", "/students?class_id=$cls1", "/students/print?class_id=$cls1",
             "/students/export?class_id=$cls1", '/api/students?q=' . rawurlencode(mb_substr($secret, 0, 4))] as $g) {
    $body = $f->get($g, 0);
    check(!str_contains($body, $secret), "GET $g لا يكشف بيانات المدرسة 1 (code {$f->code})");
}
$today = date('Y-m-d');
$posts = [
    ["/students/$s1", ['full_name' => 'HACK', 'class_id' => $cls1, 'gender' => 'male']], ["/students/$s1/delete", []],
    ["/classes/$cls1", ['name' => 'HACK']], ["/classes/$cls1/delete", []], ["/classes/$cls1/move", ['target_class_id' => $cls1]],
    ["/years/$year1", ['name' => 'HACK', 'start_year' => 2030]], ["/years/$year1/current", []], ["/years/$year1/delete", []],
    ["/subjects/$sub1", ['name_ar' => 'HACK']], ["/subjects/$sub1/delete", []],
    ["/subjects/plan/$plan1", ['coefficient' => 9]], ["/subjects/plan/$plan1/delete", []],
    ["/attendance/$att1/delete", []], ["/payments/$pay1", ['amount' => 1, 'paid_at' => $today]], ["/payments/$pay1/delete", []],
    ['/payments', ['student_id' => $s1, 'fee_type' => 'monthly', 'months' => [date('Y-m-01')], 'monthly_fee' => 1, 'paid_at' => $today]],
    ["/expenses/$exp1", ['amount' => 1, 'date' => $today]], ["/expenses/$exp1/delete", []],
    ["/salaries/$sal1", ['amount' => 1]], ["/salaries/$sal1/delete", []],
    ["/employees/$emp1", ['full_name' => 'HACK']], ["/employees/$emp1/delete", []],
    ["/users/$usr1", ['full_name' => 'HACK', 'role_id' => 1]], ["/users/$usr1/delete", []],
    ['/results/entry', ['class_id' => $cls1, 'subject_id' => $sub1, 'term' => '1', 'eval' => 'امتحان', 'score' => [$enr1 => '0']]],
    ["/students/$s1/archive", []], ["/students/$s1/restore", []], ["/students/$s1/enroll", ['class_id' => $cls1]],
    ['/attendance/roll', ['class_id' => $cls1, 'date' => $today, 'period' => 'اليوم كاملاً', 'status' => [$s1 => 'absent']]],
];
foreach ($posts as [$p, $d]) {
    $f->get('/profile');
    $f->post($p, $d, 0);
    check($f->code !== 500, "POST $p لا يسبب خطأ 500");
}
$after = $fingerprint(1);
foreach ($tables as $t) {
    check($before[$t] === $after[$t], "جدول $t للمدرسة 1 لم يتغير بعد " . count($posts) . ' محاولة من المدرسة 2');
}

echo "== الصلاحيات\n";
foreach ([
    ['surv', 'Raqib2026xx', ['/payments', '/payments/unpaid', "/students/$s1/statement", '/expenses', '/salaries', '/reports/finance',
        '/users', '/settings', '/audit', '/employees/export', '/students/export', '/platform', "/api/students/$s1/paid"]],
    ['compta', 'Hisab2026xx', ['/results', '/results/entry', '/attendance', '/classes', '/subjects', '/employees', '/users',
        '/settings', '/students/create', '/students/export', '/platform']],
] as [$u, $p, $paths]) {
    $rc = login($base, $u, $p);
    foreach ($paths as $g) {
        $rc->get($g, 0);
        check($rc->code === 403, "$u ⇒ $g = {$rc->code} (المتوقع 403)");
    }
    $rc->get('/profile');
    $rc->post("/students/$s1/delete", [], 0);
    check($rc->code === 403, "$u لا يحذف تلميذاً");
}
$admin1 = login($base, 'admin', 'Madrasa2026x');
$admin1->get('/students/export', 0);
check($admin1->code === 200, 'المدير يصدّر قائمة التلاميذ');

echo "== الاشتراك: قراءة وتصدير ثم قفل\n";
$orig = $pdo->query('SELECT trial_ends, paid_until, is_exempt, status FROM schools WHERE id = 2')->fetch(PDO::FETCH_ASSOC);
$s2 = (int) $one('SELECT MIN(id) FROM students WHERE school_id = 2');
try {
    // انتهى منذ 10 أيام ⇒ وضع القراءة
    $pdo->exec("UPDATE schools SET status = 'active', is_exempt = 0, paid_until = NULL, trial_ends = DATE_SUB(CURDATE(), INTERVAL 10 DAY) WHERE id = 2");
    $ro = login($base, 'admin', 'Falah2026xx', 'falah');
    $before2 = $fingerprint(2);   // بعد الدخول (الدخول نفسه يحدّث users.last_login_at)
    foreach (['/', '/students', "/students/$s2", '/results', '/payments', '/payments/unpaid', '/students/export',
                 '/attendance/export', '/results/annual', '/api/students?q=a', "/students/$s2/photo", '/subscription'] as $g) {
        $ro->get($g, 0);
        check(in_array($ro->code, [200, 404], true) && $ro->code !== 403, "قراءة فقط: GET $g = {$ro->code}");
    }
    $ro->get('/students');
    check(str_contains($ro->last, 'القراءة والطباعة والتصدير فقط'), 'شريط «قراءة فقط» ظاهر');
    $ro->get('/students/create', 0);
    $ro->post('/students', ['full_name' => 'جديد', 'gender' => 'male', 'class_id' => 1, 'school_number' => 99999], 0);
    check($ro->code === 303, 'قراءة فقط: POST مرفوض بتحويل (303)');
    check(str_contains($ro->follow(), 'وضع القراءة والتصدير فقط'), 'قراءة فقط: رسالة واضحة');
    $ro->get('/students');
    $ro->post("/students/$s2/delete", [], 0);
    $ro->get('/profile');
    $ro->post('/payments', ['student_id' => $s2, 'months' => [date('Y-m-01')], 'monthly_fee' => 1, 'paid_at' => $today], 0);
    check($fingerprint(2) === $before2, 'قراءة فقط: لا تغيير في بيانات المدرسة');

    // انتهى منذ 40 يوماً ⇒ قفل تام
    $pdo->exec("UPDATE schools SET trial_ends = DATE_SUB(CURDATE(), INTERVAL 40 DAY) WHERE id = 2");
    $lk = login($base, 'admin', 'Falah2026xx', 'falah');
    foreach (['/', '/students', "/students/$s2", '/students/export', '/api/students?q=a', "/students/$s2/photo"] as $g) {
        $lk->get($g, 0);
        check($lk->code === 403, "مقفل: GET $g = {$lk->code} (المتوقع 403)");
    }
    foreach (['/subscription', '/profile'] as $g) {
        $lk->get($g, 0);
        check($lk->code === 200, "مقفل: $g متاحة");
    }
} finally {
    $st = $pdo->prepare('UPDATE schools SET trial_ends = ?, paid_until = ?, is_exempt = ?, status = ? WHERE id = 2');
    $st->execute([$orig['trial_ends'], $orig['paid_until'], $orig['is_exempt'], $orig['status']]);
}

$extra = glob(__DIR__ . '/isolation.d/*.php') ?: [];
foreach ($extra as $file) {
    require $file;
}
echo "isolation: ok=$ok fail=$fail\n";
exit($fail ? 1 : 0);
