<?php
/**
 * صفحة ترقية قاعدة البيانات: https://موقعك/upgrade
 *
 * - مستقلة عن التطبيق (لا تحمّل bootstrap) لأن التطبيق الجديد يحتاج البنية الجديدة.
 * - مقفلة بالمفتاح app.setup_key في config.php؛ إن كان فارغاً تعرض الصفحة 404.
 * - 5 محاولات خاطئة ← حظر 15 دقيقة لعنوان IP.
 * - كل العمليات POST محمية برمز CSRF، والجلسة منفصلة عن جلسة التطبيق.
 */
declare(strict_types=1);

use App\Upgrade\Upgrader;

require_once BASE_PATH . '/app/Upgrade/Upgrader.php';

(static function (): void {
    $cfgFile = BASE_PATH . '/app/config/config.php';
    $cfg = is_file($cfgFile) ? require $cfgFile : null;
    $key = is_array($cfg) ? (string) ($cfg['app']['setup_key'] ?? '') : '';
    $nonce = base64_encode(random_bytes(16));
    $base = rtrim((string) ($cfg['app']['base_path'] ?? ''), '/');
    $self = $base . '/upgrade';
    $storage = BASE_PATH . '/storage';
    $backupDir = $storage . '/backups';
    $stateDir = $storage . '/cache';

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('display_errors', '0');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-{$nonce}'; img-src 'self' data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

    $log = static function (string $event) use ($storage): void {
        @file_put_contents($storage . '/logs/upgrade.log',
            '[' . date('Y-m-d H:i:s') . '] ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . ' ' . $event . "\n", FILE_APPEND | LOCK_EX);
    };
    $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // ------------------------------------------------------------------ عرض الصفحة
    $render = static function (string $title, string $body, string $refresh = '') use ($nonce, $h): void {
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
            . ($refresh !== '' ? '<meta http-equiv="refresh" content="1;url=' . $h($refresh) . '">' : '')
            . '<title>' . $h($title) . '</title><style nonce="' . $nonce . '">'
            . ':root{--g:#0f5c4d;--g2:#e3f1ec;--line:#dde3e1;--bg:#f3f5f4;--txt:#1d2624;--mut:#61706c;--red:#b42318;--red2:#fdecea;--amb:#8a5a00;--amb2:#fff4d6}'
            . '@media (prefers-color-scheme:dark){:root{--g:#5fc2a8;--g2:#16332c;--line:#2c3734;--bg:#111816;--txt:#e7eeec;--mut:#9aa9a5;--red:#ff8a80;--red2:#3a1a17;--amb:#ffcf66;--amb2:#3a2e10}}'
            . '*{box-sizing:border-box}body{margin:0;font:15px/1.7 system-ui,"Segoe UI",Tahoma,sans-serif;background:var(--bg);color:var(--txt)}'
            . '.wrap{max-width:760px;margin:0 auto;padding:24px 16px 60px}h1{font-size:1.4rem;margin:0 0 4px}h2{font-size:1.05rem;margin:0 0 12px}'
            . '.sub{color:var(--mut);margin:0 0 20px}.card{background:color-mix(in srgb,var(--bg) 30%,#fff);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:16px}'
            . '@media (prefers-color-scheme:dark){.card{background:#18211f}}'
            . '.row{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px dashed var(--line)}.row:last-child{border:0}.row>span:last-child{display:flex;gap:6px;align-items:center;flex-shrink:0}.row code{word-break:break-all}'
            . '.ok{color:var(--g);font-weight:700}.bad{color:var(--red);font-weight:700}.warnc{color:var(--amb);font-weight:700}'
            . '.alert{border-radius:10px;padding:10px 14px;margin:0 0 10px}.a-err{background:var(--red2);color:var(--red)}.a-warn{background:var(--amb2);color:var(--amb)}.a-ok{background:var(--g2);color:var(--g)}'
            . 'input[type=password],input[type=text]{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:10px;font:inherit;background:transparent;color:inherit}'
            . 'button,.btn{display:inline-block;border:0;border-radius:10px;padding:10px 18px;font:inherit;font-weight:700;cursor:pointer;background:var(--g);color:#fff;text-decoration:none}'
            . '@media (prefers-color-scheme:dark){button,.btn{color:#08201a}}'
            . 'button[disabled]{opacity:.45;cursor:not-allowed}.btn-l{background:transparent;color:var(--g);border:1px solid var(--line)}.btn-r{background:var(--red)}'
            . '.actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}form.inline{display:inline}'
            . 'pre{direction:ltr;text-align:left;white-space:pre-wrap;word-break:break-word;background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:10px;font-size:13px;max-height:260px;overflow:auto}'
            . 'progress{width:100%;height:14px;margin:10px 0;accent-color:var(--g)}'
            . 'label.chk{display:flex;gap:8px;align-items:flex-start;margin-top:10px}ol{padding-inline-start:20px;margin:0}code{direction:ltr;unicode-bidi:embed}'
            . 'table{width:100%;border-collapse:collapse}td,th{padding:6px;border-bottom:1px solid var(--line);text-align:start}td.n{font-variant-numeric:tabular-nums}'
            . '</style></head><body><div class="wrap">' . $body . '</div></body></html>';
        exit;
    };

    // ------------------------------------------------------------------ البوابة
    if ($key === '' || strlen($key) < 12) {
        http_response_code(404);
        $render('غير موجود', '<div class="card"><h1>الصفحة غير متاحة</h1><p class="sub">لتفعيل صفحة الترقية: ضع في <code>app/config/config.php</code> قيمة <code>setup_key</code> عشوائية من 12 حرفاً على الأقل، ثم أعد فتح هذه الصفحة.</p></div>');
    }
    if (!empty($cfg['app']['force_https']) && !$https) {
        header('Location: https://' . preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) . $self, true, 302);
        exit;
    }

    session_name('upgrade_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => ($base === '' ? '/' : $base . '/'), 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $csrf = $_SESSION['csrf'];
    $field = '<input type="hidden" name="_token" value="' . $h($csrf) . '">';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');

    if ($method === 'POST' && !hash_equals($csrf, (string) ($_POST['_token'] ?? ''))) {
        http_response_code(419);
        $render('انتهت الصفحة', '<div class="card"><h1>انتهت صلاحية الصفحة</h1><p><a class="btn" href="' . $h($self) . '">إعادة التحميل</a></p></div>');
    }

    // انتهاء الجلسة بعد 30 دقيقة خمول
    if (!empty($_SESSION['auth']) && time() - (int) ($_SESSION['seen'] ?? 0) > 1800) {
        $_SESSION = ['csrf' => $csrf];
    }

    // ------------------------------------------------------------------ تسجيل الدخول بالمفتاح
    $throttleFile = $stateDir . '/upgrade_throttle.json';
    $ipKey = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $loadThrottle = static function () use ($throttleFile): array {
        $d = is_file($throttleFile) ? json_decode((string) file_get_contents($throttleFile), true) : [];
        return is_array($d) ? $d : [];
    };
    $fails = array_values(array_filter($loadThrottle()[$ipKey] ?? [], static fn($t) => $t > time() - 900));
    $locked = count($fails) >= 5;

    if (empty($_SESSION['auth'])) {
        $msg = '';
        if ($method === 'POST' && $action === 'login') {
            if ($locked) {
                $msg = 'محاولات كثيرة خاطئة. انتظر 15 دقيقة.';
            } elseif (hash_equals($key, (string) ($_POST['key'] ?? ''))) {
                session_regenerate_id(true);
                $_SESSION['auth'] = true;
                $_SESSION['seen'] = time();
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $log('login ok');
                header('Location: ' . $self, true, 303);
                exit;
            } else {
                usleep(random_int(300000, 700000));
                if (!is_dir($stateDir)) {
                    @mkdir($stateDir, 0750, true);
                }
                $all = $loadThrottle();
                $all = array_filter(array_map(static fn($l) => array_values(array_filter((array) $l, static fn($t) => $t > time() - 900)), $all));
                $all[$ipKey][] = time();
                @file_put_contents($throttleFile, json_encode($all), LOCK_EX);
                $log('login failed');
                $locked = count($all[$ipKey]) >= 5;
                $msg = $locked ? 'محاولات كثيرة خاطئة. انتظر 15 دقيقة.' : 'المفتاح غير صحيح.';
            }
        }
        $render('ترقية قاعدة البيانات', '<div class="card"><h1>ترقية قاعدة البيانات</h1>'
            . '<p class="sub">أدخل قيمة <code>setup_key</code> الموجودة في ملف <code>app/config/config.php</code>.</p>'
            . ($msg !== '' ? '<div class="alert a-err">' . $h($msg) . '</div>' : '')
            . '<form method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="login">'
            . '<input type="password" name="key" autocomplete="off" required aria-label="المفتاح" placeholder="المفتاح"' . ($locked ? ' disabled' : '') . '>'
            . '<div class="actions"><button' . ($locked ? ' disabled' : '') . '>دخول</button></div></form></div>');
    }
    $_SESSION['seen'] = time();

    if ($method === 'POST' && $action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $self, true, 303);
        exit;
    }

    // ------------------------------------------------------------------ الاتصال بقاعدة البيانات
    $db = $cfg['db'] ?? [];
    try {
        if (($db['driver'] ?? 'mysql') === 'sqlite') {
            $pdo = new PDO('sqlite:' . $db['path']);
        } else {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'] ?? 'localhost', (int) ($db['port'] ?? 3306), $db['name'] ?? '', $db['charset'] ?? 'utf8mb4');
            $pdo = new PDO($dsn, (string) ($db['user'] ?? ''), (string) ($db['pass'] ?? ''), [PDO::ATTR_TIMEOUT => 10]);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $log('db connect failed: ' . $e->getMessage());
        $render('خطأ في الاتصال', '<div class="card"><h1>تعذّر الاتصال بقاعدة البيانات</h1><div class="alert a-err">' . $h($e->getMessage())
            . '</div><p>تحقق من قسم <code>db</code> في <code>app/config/config.php</code> (المضيف، اسم القاعدة، المستخدم، كلمة المرور).</p></div>');
    }

    $up = new Upgrader($pdo, BASE_PATH . '/database/upgrade.sql', $stateDir);
    $flash = '';
    $flashType = 'a-ok';

    // ------------------------------------------------------------------ تنزيل وحذف النسخ
    $backupPath = static function (string $name) use ($backupDir): ?string {
        if (!preg_match('/^backup-\d{8}-\d{6}-[a-f0-9]{8}\.sql(\.gz)?$/', $name)) {
            return null;
        }
        $p = $backupDir . '/' . $name;
        return is_file($p) ? $p : null;
    };
    if ($action === 'download' && $method === 'GET') {
        $p = $backupPath((string) ($_GET['f'] ?? ''));
        if (!$p) {
            http_response_code(404);
            exit('Not found');
        }
        $log('download ' . basename($p));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($p) . '"');
        header('Content-Length: ' . filesize($p));
        readfile($p);
        exit;
    }

    try {
        if ($method === 'POST') {
            switch ($action) {
                case 'backup':
                    @set_time_limit(120);
                    $name = $up->backup($backupDir);
                    $_SESSION['backup'] = $name;
                    $log('backup ' . $name);
                    // الإبقاء على آخر 5 نسخ فقط
                    $files = glob($backupDir . '/backup-*.sql*') ?: [];
                    rsort($files);
                    foreach (array_slice($files, 5) as $old) {
                        @unlink($old);
                    }
                    $flash = 'تم إنشاء النسخة الاحتياطية. نزّلها واحتفظ بها في حاسوبك.';
                    break;
                case 'delete_backup':
                    $p = $backupPath((string) ($_POST['f'] ?? ''));
                    if ($p) {
                        @unlink($p);
                        $log('delete backup ' . basename($p));
                        if (($_SESSION['backup'] ?? '') === basename($p)) {
                            unset($_SESSION['backup']);
                        }
                    }
                    $flash = 'تم حذف النسخة من الخادم.';
                    break;
                case 'start':
                case 'resume':
                    $server = $up->server();
                    $errors = array_filter($up->preflight(), static fn($i) => $i['level'] === 'error');
                    $hasBackup = !empty($_SESSION['backup']) && $backupPath((string) $_SESSION['backup']);
                    if (!$server['ok'] || $errors) {
                        $flash = 'لا يمكن البدء: عالج المشاكل المعروضة أولاً.';
                        $flashType = 'a-err';
                        break;
                    }
                    if (!$hasBackup && empty($_POST['confirm_backup'])) {
                        $flash = 'أنشئ نسخة احتياطية أولاً، أو أكّد أنك أخذت نسخة من phpMyAdmin.';
                        $flashType = 'a-err';
                        break;
                    }
                    if ($action === 'start' && $up->isUpgraded()) {
                        $flash = 'قاعدة البيانات مُرقّاة بالفعل.';
                        break;
                    }
                    $s = $up->start($action === 'resume');
                    $log(($action === 'resume' ? 'resume' : 'start') . ' run ' . substr($s['run'], 0, 8) . ' at ' . $s['pos']);
                    header('Location: ' . $self . '?action=run&run=' . $s['run'], true, 303);
                    exit;
                case 'clear':
                    $up->clearState();
                    $flash = 'تم مسح حالة التشغيل السابق.';
                    break;
            }
        }

        // ------------------------------------------------------------------ تشغيل دفعة (GET بمعرّف تشغيل سري)
        if ($action === 'run' && $method === 'GET') {
            $s = $up->state();
            if (!$s || !hash_equals((string) $s['run'], (string) ($_GET['run'] ?? ''))) {
                header('Location: ' . $self, true, 303);
                exit;
            }
            if (empty($s['done']) && empty($s['error'])) {
                @set_time_limit(60);
                $s = $up->step(15.0);
                if (!empty($s['error'])) {
                    $log('error at #' . $s['error']['index'] . ': ' . $s['error']['message']);
                } elseif (!empty($s['done'])) {
                    $log('done; missing=' . count($s['missing'] ?? []) . ' lost=' . json_encode(Upgrader::lost($s)));
                }
            }
            if (empty($s['done']) && empty($s['error'])) {
                $pct = $s['total'] ? (int) floor($s['pos'] * 100 / $s['total']) : 0;
                $next = $self . '?action=run&run=' . $s['run'];
                $render('جارٍ الترقية…', '<div class="card"><h1>جارٍ الترقية… ' . $pct . '%</h1>'
                    . '<progress max="100" value="' . $pct . '">' . $pct . '%</progress>'
                    . '<p>نُفّذ ' . (int) $s['pos'] . ' من ' . (int) $s['total'] . ' أمراً. <b>لا تغلق الصفحة</b>؛ ستكمل تلقائياً.</p>'
                    . '<p><a class="btn btn-l" href="' . $h($next) . '">متابعة يدوياً</a></p></div>', $next);
            }
            header('Location: ' . $self, true, 303);
            exit;
        }
    } catch (Throwable $e) {
        $log('exception: ' . $e->getMessage());
        $flash = $e->getMessage();
        $flashType = 'a-err';
    }

    // ------------------------------------------------------------------ اللوحة الرئيسية
    $server = $up->server();
    $issues = $up->preflight();
    $errors = array_filter($issues, static fn($i) => $i['level'] === 'error');
    $upgraded = $up->isUpgraded();
    $state = $up->state();
    $hasBackup = !empty($_SESSION['backup']) && $backupPath((string) $_SESSION['backup']);
    $stmts = 0;
    try {
        $stmts = count($up->statements());
    } catch (Throwable $e) {
        $issue = ['level' => 'error', 'text' => $e->getMessage()];
        $errors[] = $issue;
        $issues[] = $issue;
    }
    $storageOk = is_writable($storage) && (is_dir($backupDir) ? is_writable($backupDir) : true) && (is_dir($stateDir) ? is_writable($stateDir) : is_writable($storage));

    $mark = static fn(bool $ok, string $y = 'سليم', string $n = 'مشكلة') => $ok ? '<span class="ok">✓ ' . $y . '</span>' : '<span class="bad">✗ ' . $n . '</span>';
    $b = '<h1>ترقية قاعدة البيانات إلى الإصدار ' . Upgrader::VERSION . '</h1><p class="sub">منصة متعددة المدارس — بياناتك الحالية تصبح «المدرسة رقم 1».</p>';
    if ($flash !== '') {
        $b .= '<div class="alert ' . $flashType . '">' . $h($flash) . '</div>';
    }

    // نتيجة آخر تشغيل
    if ($state && !empty($state['error'])) {
        $b .= '<div class="card"><h2 class="bad">توقفت الترقية عند الأمر رقم ' . (int) $state['error']['index'] . ' من ' . (int) $state['total'] . '</h2>'
            . '<p>الأوامر السابقة نُفّذت بنجاح. لم يُنفّذ هذا الأمر ولا ما بعده.</p>'
            . '<p><b>رسالة الخادم:</b></p><pre>' . $h($state['error']['message']) . '</pre><p><b>الأمر:</b></p><pre>' . $h($state['error']['sql']) . '</pre>'
            . '<p>أرسل هاتين الرسالتين للدعم. بعد الإصلاح يمكنك الاستئناف من نفس الموضع (أوامر السكربت آمنة للتكرار).</p>'
            . '<div class="actions"><form class="inline" method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="resume"><input type="hidden" name="confirm_backup" value="1"><button>استئناف من الأمر ' . (int) $state['error']['index'] . '</button></form>'
            . '<form class="inline" method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="clear"><button class="btn-l">مسح الحالة</button></form></div></div>';
    } elseif ($state && !empty($state['done'])) {
        $lost = Upgrader::lost($state);
        $ok = !$lost && empty($state['missing']);
        $b .= '<div class="card"><h2 class="' . ($ok ? 'ok' : 'bad') . '">' . ($ok ? '✓ اكتملت الترقية بنجاح' : 'انتهى التنفيذ مع ملاحظات') . '</h2>'
            . '<p>بدأت ' . $h($state['started_at']) . ' وانتهت ' . $h($state['finished_at']) . ' — ' . (int) $state['total'] . ' أمراً.</p>';
        if (!empty($state['missing'])) {
            $b .= '<div class="alert a-err">ما زال ناقصاً: ' . $h(implode('، ', $state['missing'])) . '</div>';
        }
        $b .= '<table><tr><th>الجدول</th><th>قبل</th><th>بعد</th></tr>';
        foreach ($state['before'] as $t => $n) {
            $a = $state['after'][$t] ?? '—';
            $b .= '<tr><td>' . $h($t) . '</td><td class="n">' . (int) $n . '</td><td class="n ' . (isset($lost[$t]) ? 'bad' : '') . '">' . $h($a) . '</td></tr>';
        }
        $b .= '</table>';
        if ($ok) {
            $b .= '<h2 class="actions">الخطوات التالية</h2><ol>'
                . ($up->ownerExists() ? '<li>حساب مالك المنصة موجود. <a href="' . $h($base . '/login') . '">ادخل من هنا</a>.</li>'
                    : '<li>افتح <a href="' . $h($base . '/setup') . '"><code>/setup</code></a> وأنشئ حساب <b>مالك المنصة</b> بنفس المفتاح.</li>')
                . '<li>ثم <b>أفرغ <code>setup_key</code></b> في config.php (<code>\'setup_key\' =&gt; \'\'</code>) لإغلاق هذه الصفحة وصفحة الإعداد.</li>'
                . '<li>بحساب مدير المدرسة: راجع مستوى كل قسم، ثم «المواد والضوارب».</li>'
                . '<li>نزّل النسخة الاحتياطية ثم احذفها من الخادم.</li></ol>';
        }
        $b .= '</div>';
    }

    // الفحوص
    $b .= '<div class="card"><h2>1. الفحص</h2>'
        . '<div class="row"><span>PHP ' . $h(PHP_VERSION) . '</span>' . $mark(PHP_VERSION_ID >= 80000, 'مناسب', 'يتطلب 8.0+') . '</div>'
        . '<div class="row"><span>' . $h($server['label']) . '</span>' . $mark($server['ok'], 'مناسب', 'غير مدعوم') . '</div>'
        . ($server['ok'] ? '' : '<div class="alert a-err">' . $h($server['message']) . '</div>')
        . '<div class="row"><span>مجلد storage قابل للكتابة</span>' . $mark($storageOk, 'نعم', 'لا — اجعل صلاحياته 755') . '</div>'
        . '<div class="row"><span>سكربت الترقية</span>' . ($stmts ? '<span class="ok">✓ ' . $stmts . ' أمراً</span>' : '<span class="bad">✗ غير موجود</span>') . '</div>'
        . '<div class="row"><span>حالة البنية</span>' . ($upgraded ? '<span class="ok">✓ الإصدار ' . Upgrader::VERSION . ' (مكتملة)</span>' : '<span class="warnc">قديمة — تحتاج ترقية</span>') . '</div>';
    if (!$upgraded) {
        $counts = $up->counts();
        $b .= '<div class="row"><span>البيانات الحالية</span><span>' . (int) ($counts['students'] ?? 0) . ' تلميذ · ' . (int) ($counts['payments'] ?? 0) . ' دفعة · ' . (int) ($counts['Results'] ?? 0) . ' درجة · ' . (int) ($counts['users'] ?? 0) . ' مستخدم</span></div>';
    }
    if ($issues) {
        foreach ($issues as $i) {
            $b .= '<div class="alert ' . ($i['level'] === 'error' ? 'a-err' : 'a-warn') . '">' . $h($i['text']) . '</div>';
        }
    } elseif (!$upgraded) {
        $b .= '<div class="alert a-ok">فحص البيانات سليم: لا قيم ستُقطع، وكل السجلات تابعة للمدرسة 1.</div>';
    }
    $b .= '</div>';

    // النسخ الاحتياطية
    $files = glob($backupDir . '/backup-*.sql*') ?: [];
    rsort($files);
    $b .= '<div class="card"><h2>2. النسخة الاحتياطية</h2><p class="sub">نسخة SQL كاملة من كل الجداول، تُستورد من phpMyAdmin ← Import عند الحاجة.</p>';
    foreach ($files as $f) {
        $n = basename($f);
        $b .= '<div class="row"><span><code>' . $h($n) . '</code> · ' . number_format(filesize($f) / 1024, 1) . ' KB'
            . ($n === ($_SESSION['backup'] ?? '') ? ' <span class="ok">(هذه الجلسة)</span>' : '') . '</span><span>'
            . '<a class="btn btn-l" href="' . $h($self . '?action=download&f=' . rawurlencode($n)) . '">تنزيل</a> '
            . '<form class="inline" method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="delete_backup"><input type="hidden" name="f" value="' . $h($n) . '"><button class="btn-l">حذف</button></form></span></div>';
    }
    $b .= '<form method="post" action="' . $h($self) . '" class="actions">' . $field . '<input type="hidden" name="action" value="backup"><button' . ($storageOk ? '' : ' disabled') . '>إنشاء نسخة احتياطية الآن</button></form></div>';

    // التنفيذ
    $canRun = $server['ok'] && !$errors && $stmts > 0 && !$upgraded && !($state && !empty($state['error']));
    $b .= '<div class="card"><h2>3. التنفيذ</h2>';
    if ($upgraded) {
        $b .= '<div class="alert a-ok">قاعدة البيانات على الإصدار ' . Upgrader::VERSION . '. لا حاجة لتنفيذ شيء.</div>'
            . '<p>أفرغ <code>setup_key</code> في config.php بعد إنشاء حساب المالك لإغلاق هذه الصفحة.</p>';
    } else {
        $b .= '<p>ستُنفَّذ الأوامر واحداً واحداً على دفعات قصيرة، وتتوقف عند أول خطأ مع عرضه. لا يُحذف أي سجل.</p>'
            . '<form method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="start">'
            . ($hasBackup ? '<p class="ok">✓ أُنشئت نسخة احتياطية في هذه الجلسة.</p>'
                : '<label class="chk"><input type="checkbox" name="confirm_backup" value="1"> <span>أخذت نسخة احتياطية بنفسي من phpMyAdmin ← Export</span></label>')
            . '<div class="actions"><button' . ($canRun ? '' : ' disabled') . '>بدء الترقية</button></div></form>';
    }
    $b .= '</div>';
    $b .= '<form method="post" action="' . $h($self) . '">' . $field . '<input type="hidden" name="action" value="logout"><button class="btn-l">خروج</button></form>';

    $render('ترقية قاعدة البيانات', $b);
})();
