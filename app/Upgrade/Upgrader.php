<?php
/**
 * محرك ترقية قاعدة البيانات إلى الإصدار 3 (متعدد المدارس).
 * مستقل تماماً عن باقي التطبيق لأن التطبيق الجديد لا يعمل على البنية القديمة.
 *
 * المبادئ:
 *  - فحص مسبق للبيانات قبل أي تغيير (قيم ستُقطع، مدارس غير متوقعة…).
 *  - نسخة احتياطية كاملة قبل التنفيذ.
 *  - تنفيذ الأوامر واحداً واحداً على دفعات قصيرة (تجنباً لمهلة الاستضافة)،
 *    والتوقف عند أول خطأ مع عرض الأمر ورسالة الخطأ.
 *  - تحقق بعدي: الأعمدة والجداول المطلوبة + عدد السجلات قبل/بعد.
 */
declare(strict_types=1);

namespace App\Upgrade;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class Upgrader
{
    public const VERSION = '3';

    /** جداول يجب أن تكون موجودة قبل الترقية */
    public const REQUIRED_TABLES = ['users', 'roles', 'schools', 'students', 'classes', 'school_years', 'subjects',
        'Results', 'attendance_students', 'payments', 'expenses', 'salaries', 'employees'];

    /** جداول تُعدّ سجلاتها قبل وبعد للتأكد من عدم فقدان أي بيانات */
    public const COUNT_TABLES = ['users', 'students', 'classes', 'school_years', 'subjects', 'Results',
        'attendance_students', 'payments', 'expenses', 'salaries', 'employees'];

    /** ما يحتاجه الإصدار 3: الجدول => أعمدة لا بد منها */
    public const TARGET = [
        'schools'             => ['status', 'stage', 'trial_ends', 'paid_until', 'is_exempt'],
        'users'               => ['school_id', 'is_active', 'is_tester'],
        'school_years'        => ['school_id', 'start_year'],
        'classes'             => ['school_id', 'level_code', 'series'],
        'students'            => ['school_id', 'status'],
        'subjects'            => ['school_id', 'name_fr', 'max_score'],
        'subject_plans'       => ['school_id', 'level_code', 'series', 'subject_id', 'max_score', 'coefficient'],
        'Results'             => ['school_id', 'exam_type'],
        'attendance_students' => ['school_id', 'status', 'subject_id'],
        'staff_attendance'    => ['school_id', 'employee_id', 'status'],
        'payments'            => ['school_id'],
        'expenses'            => ['school_id'],
        'salaries'            => ['school_id'],
        'employees'           => ['school_id'],
        'settings'            => ['school_id', 'setting_key', 'setting_value'],
        'subscriptions'       => ['school_id', 'period_to'],
        'login_attempts'      => ['username', 'ip'],
        'audit_log'           => ['school_id', 'action'],
    ];

    /** أعمدة سيُصغَّر نوعها: [جدول, عمود, أقصى طول جديد] — أي قيمة أطول ستُرفض أو تُقطع */
    private const SHRINK = [
        ['Results', 'term', 10], ['Results', 'exam_type', 20],
        ['attendance_students', 'period', 30],
        ['employees', 'salary_type', 10], ['employees', 'status', 10],
        ['students', 'status', 10],
    ];

    /** جداول المدرسة التي كان فيها school_id أصلاً */
    private const OLD_TENANT = ['classes', 'school_years', 'payments', 'expenses', 'salaries', 'employees', 'attendance_students'];

    private string $driver;
    private ?array $tableCache = null;

    public function __construct(private PDO $pdo, private string $sqlFile, private string $stateDir)
    {
        $this->driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!is_dir($stateDir)) {
            @mkdir($stateDir, 0750, true);
        }
    }

    /* ------------------------------------------------------------------ */
    /*  معلومات وفحوص                                                     */
    /* ------------------------------------------------------------------ */

    /** خادم قاعدة البيانات: السكربت يستعمل صيغ MariaDB (ADD COLUMN IF NOT EXISTS…) */
    public function server(): array
    {
        if ($this->driver === 'sqlite') {
            return ['label' => 'SQLite ' . $this->pdo->query('SELECT sqlite_version()')->fetchColumn(), 'ok' => true, 'message' => 'بيئة اختبار'];
        }
        $v = (string) $this->pdo->query('SELECT VERSION()')->fetchColumn();
        if (stripos($v, 'mariadb') === false) {
            return ['label' => 'MySQL ' . $v, 'ok' => false,
                'message' => 'سكربت الترقية مكتوب لـ MariaDB (المستعملة في InfinityFree). خادمك MySQL ولا يدعم بعض الصيغ.'];
        }
        preg_match('/^(\d+\.\d+(?:\.\d+)?)/', $v, $m);
        $ok = version_compare($m[1] ?? '0', '10.5', '>=');
        return ['label' => 'MariaDB ' . ($m[1] ?? $v), 'ok' => $ok, 'message' => $ok ? '' : 'يتطلب MariaDB 10.5 أو أحدث.'];
    }

    public function tables(): array
    {
        if ($this->tableCache !== null) {
            return $this->tableCache;
        }
        $sql = $this->driver === 'sqlite'
            ? "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            : "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'";
        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_NUM);
        return $this->tableCache = array_map(static fn($r) => (string) $r[0], $rows);
    }

    public function hasTable(string $t): bool
    {
        return in_array($t, $this->tables(), true);
    }

    public function columns(string $t): array
    {
        if (!$this->hasTable($t)) {
            return [];
        }
        if ($this->driver === 'sqlite') {
            return array_column($this->pdo->query('PRAGMA table_info(' . $this->q($t) . ')')->fetchAll(PDO::FETCH_ASSOC), 'name');
        }
        return array_column($this->pdo->query('SHOW COLUMNS FROM ' . $this->q($t))->fetchAll(PDO::FETCH_ASSOC), 'Field');
    }

    /** الأعمدة/الجداول الناقصة عن الإصدار 3 (فارغة = البنية مكتملة) */
    public function missing(): array
    {
        $this->tableCache = null;
        $out = [];
        foreach (self::TARGET as $t => $cols) {
            if (!$this->hasTable($t)) {
                $out[] = "الجدول {$t}";
                continue;
            }
            $have = $this->columns($t);
            foreach ($cols as $c) {
                if (!in_array($c, $have, true)) {
                    $out[] = "{$t}.{$c}";
                }
            }
        }
        return $out;
    }

    public function isUpgraded(): bool
    {
        return $this->missing() === [];
    }

    public function counts(): array
    {
        $out = [];
        foreach (self::COUNT_TABLES as $t) {
            if ($this->hasTable($t)) {
                $out[$t] = (int) $this->pdo->query('SELECT COUNT(*) FROM ' . $this->q($t))->fetchColumn();
            }
        }
        return $out;
    }

    public function ownerExists(): bool
    {
        try {
            return (int) $this->pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 9')->fetchColumn() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * فحص البيانات قبل الترقية.
     * @return list<array{level:string,text:string}>  error = يمنع التنفيذ، warn = تنبيه
     */
    public function preflight(): array
    {
        $issues = [];
        $missing = array_values(array_filter(self::REQUIRED_TABLES, fn($t) => !$this->hasTable($t)));
        if ($missing) {
            $issues[] = ['level' => 'error', 'text' => 'جداول أساسية غير موجودة: ' . implode('، ', $missing)
                . '. تأكد أن config.php يشير إلى قاعدة بيانات المدرسة الصحيحة.'];
            return $issues;
        }
        if ($this->isUpgraded()) {
            return $issues; // بعد الترقية تصبح مدارس متعددة أمراً طبيعياً
        }

        $len = $this->driver === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';
        foreach (self::SHRINK as [$t, $c, $max]) {
            if (!in_array($c, $this->columns($t), true)) {
                continue;
            }
            $n = (int) $this->pdo->query("SELECT COUNT(*) FROM {$this->q($t)} WHERE {$len}({$this->q($c)}) > {$max}")->fetchColumn();
            if ($n > 0) {
                $sample = $this->pdo->query("SELECT DISTINCT {$this->q($c)} FROM {$this->q($t)} WHERE {$len}({$this->q($c)}) > {$max} LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
                $issues[] = ['level' => 'error', 'text' => "في {$t}.{$c} يوجد {$n} سجل بقيمة أطول من {$max} حرفاً (مثل: «"
                    . implode('»، «', array_map('strval', $sample)) . "»). صحّحها في phpMyAdmin أولاً وإلا ستُرفض الترقية."];
            }
        }

        foreach (self::OLD_TENANT as $t) {
            if (!in_array('school_id', $this->columns($t), true)) {
                continue;
            }
            $rows = $this->pdo->query("SELECT school_id, COUNT(*) AS n FROM {$this->q($t)} WHERE school_id IS NULL OR school_id <> 1 GROUP BY school_id")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $issues[] = ['level' => 'warn', 'text' => "في {$t} يوجد {$r['n']} سجل مرتبط بالمدرسة رقم «" . ($r['school_id'] ?? 'فارغ')
                    . '» وليس 1. مدرستك الحالية ستصبح رقم 1، فلن تظهر هذه السجلات فيها حتى تُصحَّح.'];
            }
        }

        if (in_array('role_id', $this->columns('users'), true)) {
            $n = (int) $this->pdo->query('SELECT COUNT(*) FROM users WHERE role_id NOT IN (1, 2, 3, 9) OR role_id IS NULL')->fetchColumn();
            if ($n > 0) {
                $issues[] = ['level' => 'warn', 'text' => "{$n} مستخدم بدور غير معروف (ليس مديراً ولا مراقباً ولا محاسباً): لن يستطيعوا الدخول بعد الترقية."];
            }
        }

        if ($this->hasTable('subjects') && (int) $this->pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn() === 0) {
            $issues[] = ['level' => 'warn', 'text' => 'لا توجد مواد مسجلة؛ ستحتاج لإضافتها من القالب في صفحة «المواد والضوارب».'];
        }
        return $issues;
    }

    /* ------------------------------------------------------------------ */
    /*  النسخة الاحتياطية                                                  */
    /* ------------------------------------------------------------------ */

    /** يكتب نسخة SQL كاملة (قابلة للاستيراد من phpMyAdmin) ويعيد اسم الملف */
    public function backup(string $dir): string
    {
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            throw new RuntimeException('تعذّر إنشاء مجلد النسخ الاحتياطية.');
        }
        $gz = function_exists('gzopen');
        $name = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . ($gz ? '.sql.gz' : '.sql');
        $path = $dir . '/' . $name;
        $fh = $gz ? gzopen($path, 'wb6') : fopen($path, 'wb');
        if (!$fh) {
            throw new RuntimeException('تعذّر إنشاء ملف النسخة الاحتياطية.');
        }
        $w = $gz ? static fn(string $s) => gzwrite($fh, $s) : static fn(string $s) => fwrite($fh, $s);

        try {
            $w("-- نسخة احتياطية قبل الترقية — " . date('Y-m-d H:i:s') . "\n");
            if ($this->driver !== 'sqlite') {
                $w("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");
            }
            $unbuffered = $this->driver === 'mysql' && defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY');
            foreach ($this->tables() as $t) {
                $w("DROP TABLE IF EXISTS {$this->q($t)};\n" . $this->createSql($t) . ";\n");
                if ($unbuffered) {
                    $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                }
                $stmt = $this->pdo->query('SELECT * FROM ' . $this->q($t));
                $batch = [];
                $cols = null;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols ??= implode(', ', array_map(fn($c) => $this->q((string) $c), array_keys($row)));
                    $batch[] = '(' . implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $this->pdo->quote((string) $v), $row)) . ')';
                    if (count($batch) >= 100) {
                        $w("INSERT INTO {$this->q($t)} ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch) {
                    $w("INSERT INTO {$this->q($t)} ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                $stmt->closeCursor();
                if ($unbuffered) {
                    $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
                }
                $w("\n");
            }
            if ($this->driver !== 'sqlite') {
                $w("SET FOREIGN_KEY_CHECKS = 1;\n");
            }
            $w("-- نهاية النسخة\n");
        } catch (Throwable $e) {
            $gz ? gzclose($fh) : fclose($fh);
            @unlink($path);
            throw $e;
        }
        $gz ? gzclose($fh) : fclose($fh);
        @chmod($path, 0640);
        return $name;
    }

    private function createSql(string $t): string
    {
        if ($this->driver === 'sqlite') {
            $st = $this->pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?");
            $st->execute([$t]);
            return (string) $st->fetchColumn();
        }
        return (string) $this->pdo->query('SHOW CREATE TABLE ' . $this->q($t))->fetch(PDO::FETCH_NUM)[1];
    }

    /* ------------------------------------------------------------------ */
    /*  التنفيذ على دفعات                                                  */
    /* ------------------------------------------------------------------ */

    /** يقسم ملف SQL إلى أوامر مع تجاهل التعليقات واحترام النصوص بين علامات التنصيص */
    public static function split(string $sql): array
    {
        $out = [];
        $buf = '';
        $n = strlen($sql);
        for ($i = 0; $i < $n; $i++) {
            $ch = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($ch === '-' && $next === '-' && ($i + 2 >= $n || ctype_space($sql[$i + 2]))) {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $n : $end;
                $buf .= "\n";
                continue;
            }
            if ($ch === '#') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $n : $end;
                $buf .= "\n";
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $n : $end + 1;
                $buf .= ' ';
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $j = $i + 1;
                while ($j < $n) {
                    if ($sql[$j] === '\\' && $ch !== '`') {
                        $j += 2;
                        continue;
                    }
                    if ($sql[$j] === $ch) {
                        if (($sql[$j + 1] ?? '') === $ch) { // '' داخل النص
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $buf .= substr($sql, $i, $j - $i + 1);
                $i = $j;
                continue;
            }
            if ($ch === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }

    public function statements(): array
    {
        $sql = @file_get_contents($this->sqlFile);
        if ($sql === false || $sql === '') {
            throw new RuntimeException('ملف database/upgrade.sql غير موجود. ارفع مجلد database كاملاً.');
        }
        return self::split($sql);
    }

    public function state(): ?array
    {
        $f = $this->stateDir . '/upgrade_state.json';
        if (!is_file($f)) {
            return null;
        }
        $s = json_decode((string) file_get_contents($f), true);
        return is_array($s) ? $s : null;
    }

    private function saveState(array $s): void
    {
        file_put_contents($this->stateDir . '/upgrade_state.json', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    public function clearState(): void
    {
        @unlink($this->stateDir . '/upgrade_state.json');
    }

    /** يبدأ تشغيلاً جديداً (أو يستأنف من موضع الخطأ إذا $resume) */
    public function start(bool $resume = false): array
    {
        $old = $this->state();
        $total = count($this->statements());
        if ($resume && $old && empty($old['done'])) {
            $old['error'] = null;
            $old['run'] = bin2hex(random_bytes(16));
            $old['total'] = $total;
            $this->saveState($old);
            return $old;
        }
        $s = [
            'run' => bin2hex(random_bytes(16)),
            'total' => $total,
            'pos' => 0,
            'done' => false,
            'error' => null,
            'started_at' => date('Y-m-d H:i:s'),
            'finished_at' => null,
            'before' => $this->counts(),
            'after' => null,
            'missing' => null,
        ];
        $this->saveState($s);
        return $s;
    }

    /**
     * ينفذ أوامر حتى نفاد الوقت المحدد ثم يتوقف ليكمل في طلب لاحق.
     * يُقفل ملفاً لمنع تشغيلين متزامنين.
     */
    public function step(float $budgetSeconds = 15.0): array
    {
        $lock = fopen($this->stateDir . '/upgrade.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('عملية ترقية أخرى تعمل الآن. انتظر قليلاً ثم حدّث الصفحة.');
        }
        try {
            $s = $this->state();
            if (!$s || !empty($s['done']) || !empty($s['error'])) {
                return $s ?? [];
            }
            $list = $this->statements();
            $t0 = microtime(true);
            while ($s['pos'] < count($list)) {
                $sql = $list[$s['pos']];
                try {
                    $this->pdo->exec($sql);
                } catch (PDOException $e) {
                    $s['error'] = [
                        'index' => $s['pos'] + 1,
                        'sql' => mb_substr($sql, 0, 600),
                        'message' => $e->getMessage(),
                    ];
                    $this->saveState($s);
                    return $s;
                }
                $s['pos']++;
                if ($s['pos'] % 5 === 0) {
                    $this->saveState($s);
                }
                if (microtime(true) - $t0 > $budgetSeconds) {
                    break;
                }
            }
            if ($s['pos'] >= count($list)) {
                $this->tableCache = null;
                $s['after'] = $this->counts();
                $s['missing'] = $this->missing();
                $s['done'] = true;
                $s['finished_at'] = date('Y-m-d H:i:s');
                if ($s['missing'] === []) {
                    $this->markVersion();
                }
            }
            $this->saveState($s);
            return $s;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** السجلات التي نقص عددها بعد الترقية (يجب أن تكون فارغة) */
    public static function lost(array $s): array
    {
        $lost = [];
        foreach (($s['before'] ?? []) as $t => $n) {
            $after = $s['after'][$t] ?? null;
            if ($after !== null && $after < $n) {
                $lost[$t] = [$n, $after];
            }
        }
        return $lost;
    }

    private function markVersion(): void
    {
        $del = $this->pdo->prepare('DELETE FROM settings WHERE school_id = 0 AND setting_key IN (?, ?)');
        $del->execute(['db_version', 'db_upgraded_at']);
        $ins = $this->pdo->prepare('INSERT INTO settings (school_id, setting_key, setting_value) VALUES (0, ?, ?)');
        $ins->execute(['db_version', self::VERSION]);
        $ins->execute(['db_upgraded_at', date('Y-m-d H:i:s')]);
    }

    private function q(string $ident): string
    {
        return '`' . str_replace('`', '``', $ident) . '`';
    }
}
