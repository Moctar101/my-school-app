<?php
/**
 * يزحف على كل صفحات GET الداخلية لعدة مستخدمين ويحفظ HTML مطبّعاً (بلا رموز CSRF) في مجلد،
 * للمقارنة قبل/بعد تعديل واسع (مثلاً: نقل النصوص إلى ملفات اللغة يجب ألا يغيّر الصفحات العربية حرفاً).
 *   php audit/tools/crawl.php <out_dir> <demo_password> [max_pages_per_user]
 *   UI_LANG=fr php audit/tools/crawl.php …   (الزحف بالواجهة الفرنسية)
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/tests/lib/client.php';

[$_, $out, $demoPass] = $argv + [null, null, null];
$max = (int) ($argv[3] ?? 400);
if (!$out || !$demoPass) {
    fwrite(STDERR, "usage: crawl.php <out> <demo_password> [max]\n");
    exit(1);
}
$base = getenv('BASE') ?: 'http://127.0.0.1:8000';
@mkdir($out, 0777, true);

$users = [
    ['demo', 'admin', $demoPass], ['demo', 'surv', $demoPass], ['demo', 'compta', $demoPass], ['demo', 'prof1', $demoPass],
    ['', 'owner', 'Platf0rm2026'],
];
$skip = '#/(logout|backup/download|export|template|download|logo|media|photo|import/run|demo/reset|impersonate)#';
$total = 0;
$lang = getenv('UI_LANG') ?: '';
foreach ($users as [$code, $user, $pass]) {
    $c = new Client($base);
    $c->get('/login');
    if ($lang) {
        $c->post('/lang', ['locale' => $lang]); // يصبح لغة الحساب عند الدخول
    }
    $c->post('/login', ['school_code' => $code, 'username' => $user, 'password' => $pass]);
    $tag = ($code ?: 'platform') . '-' . $user;
    // صفحة الدخول للزائر أيضاً
    $queue = ['/'];
    $seen = [];
    $n = 0;
    while ($queue && $n < $max) {
        $path = array_shift($queue);
        if (isset($seen[$path])) {
            continue;
        }
        $seen[$path] = true;
        try {
            $body = $c->get($path, 0);
        } catch (Throwable $e) {
            file_put_contents("$out/_errors.txt", "$tag $path " . $e->getMessage() . "\n", FILE_APPEND);
            continue;
        }
        if (in_array($c->code, [301, 302], true) && $c->location) {
            $l = parse_url($c->location);
            $queue[] = ($l['path'] ?? '/') . (isset($l['query']) ? '?' . $l['query'] : '');
            continue;
        }
        if ($c->code !== 200 || !str_contains($body, '<html')) {
            continue;
        }
        $n++;
        $norm = preg_replace(['/[a-f0-9]{64}/', '/\b\d{2}:\d{2}(:\d{2})?\b/', '/nonce-[A-Za-z0-9+\/=]+/', '/nonce="[^"]+"/'], ['TOKEN', 'HH:MM', 'nonce', 'nonce'], $body);
        file_put_contents($out . '/' . $tag . '__' . trim(preg_replace('#[^a-z0-9]+#i', '_', $path), '_') . '.html', $norm);
        file_put_contents("$out/_index.txt", "$tag $path\n", FILE_APPEND); // للقطات: قائمة الصفحات الفعلية
        preg_match_all('#href="(/[^"\#]*)"#', $body, $m);
        foreach ($m[1] as $h) {
            $h = html_entity_decode($h);
            if (preg_match($skip, $h) || preg_match('/\.(css|js|png|jpg|ico|webp|svg)(\?|$)/', $h)) {
                continue;
            }
            // حدّ للتنوّع: صفحتان لكل نمط (مثلاً /students/{id})
            $pattern = preg_replace('#\d+#', 'N', parse_url($h, PHP_URL_PATH) ?? '');
            $cnt = count(array_filter(array_keys($seen), static fn($p) => preg_replace('#\d+#', 'N', parse_url($p, PHP_URL_PATH) ?? '') === $pattern));
            if (!isset($seen[$h]) && $cnt < 2 && !in_array($h, $queue, true)) {
                $queue[] = $h;
            }
        }
    }
    echo "$tag: $n pages\n";
    $total += $n;
}
$g = new Client($base);
if ($lang) {
    $g->get('/login', 0);
    $g->post('/lang', ['locale' => $lang], 0);
}
foreach (['/login', '/register', '/s/demo'] as $p) {
    $g->get($p, 0);
    file_put_contents($out . '/guest__' . trim(str_replace('/', '_', $p), '_') . '.html', preg_replace(['/[a-f0-9]{64}/'], ['TOKEN'], $g->last));
}
echo "total: $total\n";
