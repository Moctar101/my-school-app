<?php
/**
 * اختبار IDOR وصلاحيات حي (لا يعدّل الكود):
 *   php audit/tools/idor_test.php http://127.0.0.1:8000
 * 1) falah (مدير المدرسة 2) يطلب معرّفات المدرسة 1 (GET + POST) ثم نقارن بصمة جداول المدرسة 1 قبل/بعد.
 * 2) المراقب والمحاسب على صفحات خارج صلاحياتهم.
 * 3) تجاوز الاشتراك: مدرسة منتهية الاشتراك.
 */
declare(strict_types=1);
require __DIR__ . '/client.inc.php';
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$pdo = new PDO('mysql:host=127.0.0.1;dbname=school;charset=utf8mb4', 'school', 'school');
$tables = ['students', 'classes', 'payments', 'expenses', 'salaries', 'employees', 'users', 'subjects', 'subject_plans', 'attendance_students', 'school_years', 'Results'];
$fp = function () use ($pdo, $tables): array {
    $o = [];
    foreach ($tables as $t) {
        $cols = implode(',', array_map(fn($c) => "IFNULL(`$c`,'')", array_column($pdo->query("SHOW COLUMNS FROM $t")->fetchAll(PDO::FETCH_ASSOC), 'Field')));
        $r = $pdo->query("SELECT COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS('|',$cols))),0) FROM $t WHERE school_id=1")->fetch(PDO::FETCH_NUM);
        $o[$t] = implode('/', $r);
    }
    return $o;
};
$secret = (string) $pdo->query("SELECT full_name FROM students WHERE id=1")->fetchColumn();   // اسم تلميذ من المدرسة 1
$login = function (string $u, string $p) use ($base): Client {
    $c = new Client($base);
    $c->get('/login');
    $c->post('/login', ['username' => $u, 'password' => $p], 0);
    if ($c->code !== 302) { throw new RuntimeException("login $u failed {$c->code}"); }
    $c->get('/', 0);
    return $c;
};
$out = [];
$row = function (string $who, string $m, string $path, Client $c, string $body) use (&$out, $secret) {
    $leak = $secret !== '' && str_contains($body, $secret) ? 'LEAK' : '-';
    $out[] = sprintf("%-8s %-4s %-40s %3d %-5s %s", $who, $m, $path, $c->code, $leak, $c->location ?? '');
};

// ---------- 1) IDOR ----------
$before = $fp();
$c = $login('falah', 'Falah2026xx');
$gets = ['/students/1', '/students/1/edit', '/students/1/statement', '/students/1/photo', '/results/transcript/1',
    '/attendance/notice/1', '/api/students/1/paid', '/payments/1/edit', '/payments/receipt?ids=1', '/payments/receipt?id=1',
    '/expenses/1/receipt', '/salaries/1/receipt', '/results/entry?class_id=1&term=' . rawurlencode('الأول'),
    '/results?class_id=1', '/results/annual?class_id=1', '/payments?class_id=1', '/payments/unpaid?class_id=1',
    '/attendance/roll?class_id=1', '/attendance/report?class_id=1', '/students?class_id=1', '/students/print?class_id=1',
    '/students/export?class_id=1', '/api/students?q=' . rawurlencode(mb_substr($secret, 0, 4))];
foreach ($gets as $g) { $b = $c->get($g, 0); $row('falah', 'GET', $g, $c, $b); }
$posts = [
    ['/students/1', ['full_name' => 'HACK', 'class_id' => 1, 'gender' => 'ذكر']],
    ['/students/1/delete', []],
    ['/classes/1', ['name' => 'HACK']],
    ['/classes/1/delete', []],
    ['/classes/1/move', ['target_class_id' => 1]],
    ['/years/1', ['name' => 'HACK']],
    ['/years/1/current', []],
    ['/years/1/delete', []],
    ['/subjects/1', ['name' => 'HACK']],
    ['/subjects/1/delete', []],
    ['/subjects/plan/1', ['coefficient' => 9]],
    ['/subjects/plan/1/delete', []],
    ['/attendance/1/delete', []],
    ['/payments/1', ['amount' => 1, 'paid_at' => date('Y-m-d')]],
    ['/payments/1/delete', []],
    ['/payments', ['student_id' => 1, 'fee_type' => 'monthly', 'periods' => [date('Y-m-01')], 'amount' => 1, 'paid_at' => date('Y-m-d'), 'method' => 'cash']],
    ['/expenses/1', ['title' => 'HACK', 'amount' => 1, 'spent_at' => date('Y-m-d')]],
    ['/expenses/1/delete', []],
    ['/salaries/1', ['amount' => 1]],
    ['/salaries/1/delete', []],
    ['/employees/1', ['full_name' => 'HACK']],
    ['/employees/1/delete', []],
    ['/users/2', ['full_name' => 'HACK', 'role' => 1]],
    ['/users/2/delete', []],
    ['/results/entry', ['class_id' => 1, 'subject_id' => 1, 'term' => 'الأول', 'exam_type' => 'exam', 'scores' => [1 => 0]]],
    ['/attendance/roll', ['class_id' => 1, 'date' => date('Y-m-d'), 'absent' => [1]]],
];
foreach ($posts as [$p, $d]) { $c->get('/profile'); $b = $c->post($p, $d, 0); $row('falah', 'POST', $p, $c, $b . ($c->location ? $c->get($c->location, 0) : '')); }
$after = $fp();
$diff = array_keys(array_filter($tables, fn($t) => $before[$t] !== $after[$t]));
$out[] = 'SCHOOL1-FINGERPRINT-CHANGED: ' . ($diff ? implode(',', array_map(fn($i) => $tables[$i], $diff)) : 'none');

// ---------- 2) الأدوار ----------
$roleTests = [
    ['surv', 'Raqib2026xx', ['/payments', '/payments/unpaid', '/students/1/statement', '/expenses', '/salaries', '/reports/finance', '/users', '/settings', '/audit', '/employees/export', '/platform', '/api/students/1/paid']],
    ['compta', 'Hisab2026xx', ['/results', '/results/entry', '/attendance', '/classes', '/subjects', '/employees', '/users', '/settings', '/students/create', '/students/export', '/platform']],
];
foreach ($roleTests as [$u, $p, $paths]) {
    $rc = $login($u, $p);
    foreach ($paths as $g) { $b = $rc->get($g, 0); $row($u, 'GET', $g, $rc, $b); }
    $rc->get('/profile');
    $b = $rc->post('/students/1/delete', [], 0); $row($u, 'POST', '/students/1/delete', $rc, $b);
}

// ---------- 3) الاشتراك المنتهي ----------
$pdo->exec("UPDATE schools SET trial_ends = DATE_SUB(CURDATE(), INTERVAL 1 DAY), paid_until = NULL WHERE id=2");
$pdo->exec("UPDATE schools SET status='active' WHERE id=2");
$ec = $login('falah', 'Falah2026xx');
$s2 = (int) $pdo->query("SELECT MIN(id) FROM students WHERE school_id=2")->fetchColumn();
foreach (['/', '/students', "/students/$s2", '/api/students?q=a', "/api/students/$s2/paid", '/payments', '/results', '/subscription', '/profile', '/students/export', "/students/$s2/photo"] as $g) {
    $b = $ec->get($g, 0); $row('expired', 'GET', $g, $ec, $b);
}
$ec->get('/subscription');
$b = $ec->post('/students', ['full_name' => 'X'], 0); $row('expired', 'POST', '/students', $ec, $b);
echo implode("\n", $out), "\n";
