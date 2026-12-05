<?php
/** قياس: زمن الاستجابة، حجم HTML، عدد استعلامات SQL لكل صفحة (فرق Questions). php audit/tools/perf.php */
declare(strict_types=1);
require __DIR__ . '/client.inc.php';
$base = 'http://127.0.0.1:8000';
$pdo = new PDO('mysql:host=127.0.0.1;dbname=school;charset=utf8mb4', 'school', 'school');
$q = fn() => (int) $pdo->query("SHOW GLOBAL STATUS LIKE 'Questions'")->fetch(PDO::FETCH_NUM)[1];
$c = new Client($base);
$c->get('/login'); $c->post('/login', ['username' => 'najah', 'password' => 'Madrasa2026x'], 0);
$t1 = rawurlencode('الأول');
$pages = ['/', '/students', '/students/1', '/classes', '/subjects', '/attendance', '/attendance/roll?class_id=1',
    "/results?class_id=7&term=$t1", '/results/annual?class_id=7', "/results/entry?class_id=7&term=$t1", "/results/transcript/55?term=$t1",
    '/payments', '/payments/unpaid', '/payments/create', '/payments/journal', '/students/1/statement', '/reports/finance',
    '/expenses', '/salaries', '/employees', '/users', '/settings', '/audit'];
printf("%-40s %6s %8s %5s\n", 'page', 'ms', 'KB', 'SQL');
foreach ($pages as $p) {
    $c->get($p, 0); // warm
    $before = $q(); $t = microtime(true);
    $body = $c->get($p, 0);
    $ms = (microtime(true) - $t) * 1000;
    $n = $q() - $before - 1; // نطرح استعلام القياس نفسه
    printf("%-40s %6.0f %8.1f %5d %s\n", $p, $ms, strlen($body) / 1024, $n, $c->code);
}
