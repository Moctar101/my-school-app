<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * طبقة قاعدة البيانات: كل الاستعلامات مُهيّأة مسبقاً (Prepared Statements)
 * وأسماء الأعمدة في insert/update تأتي من الكود فقط وتُفحص بنمط صارم.
 */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = config('db', []);
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ];
            if (($c['driver'] ?? 'mysql') === 'sqlite') {
                self::$pdo = new PDO('sqlite:' . $c['path'], null, null, $options);
                self::$pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $c['host'] ?? 'localhost',
                    (int) ($c['port'] ?? 3306),
                    $c['name'] ?? '',
                    $c['charset'] ?? 'utf8mb4'
                );
                try {
                    self::$pdo = new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), $options);
                } catch (\PDOException $e) {
                    // لا نُظهر رسالة PDO (قد تحتوي اسم المستخدم والخادم)
                    throw new \RuntimeException(__('connexion_a_la_base_de_donnees'), 0, $e);
                }
                $offset = (new \DateTime())->format('P');
                self::$pdo->exec("SET time_zone = '" . $offset . "'");
                self::$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
            }
        }
        return self::$pdo;
    }

    public static function setPdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach (array_values($params) === $params ? $params : [] as $i => $v) {
            $stmt->bindValue($i + 1, $v, self::type($v));
        }
        if (array_values($params) !== $params) {
            foreach ($params as $k => $v) {
                $stmt->bindValue(':' . ltrim((string) $k, ':'), $v, self::type($v));
            }
        }
        $stmt->execute();
        return $stmt;
    }

    private static function type($v): int
    {
        if (is_int($v)) {
            return PDO::PARAM_INT;
        }
        if (is_bool($v)) {
            return PDO::PARAM_BOOL;
        }
        if ($v === null) {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = [])
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    private static function ident(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Invalid identifier');
        }
        return '`' . $name . '`';
    }

    /**
     * جداول خاصة بكل مدرسة: الإضافة تضع school_id تلقائياً،
     * والتعديل والحذف بالمعرّف يُقيَّدان تلقائياً بمدرسة المستخدم الحالي
     * (طبقة حماية ثانية ضد الوصول لبيانات مدرسة أخرى).
     */
    public const TENANT_TABLES = ['students', 'enrollments', 'classes', 'school_years', 'subjects', 'subject_plans', 'results',
        'attendance_students', 'staff_attendance', 'payments', 'expenses', 'expense_categories', 'salaries', 'employees',
        'grade_log', 'teacher_assignments'];

    private static function scoped(string $table): bool
    {
        return in_array($table, self::TENANT_TABLES, true) && Tenant::id() > 0;
    }

    public static function insert(string $table, array $data): int
    {
        if (self::scoped($table) && !array_key_exists('school_id', $data)) {
            $data['school_id'] = Tenant::id();
        }
        $cols = array_map([self::class, 'ident'], array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        self::run(
            'INSERT INTO ' . self::ident($table) . ' (' . implode(', ', $cols) . ') VALUES (' . $marks . ')',
            array_values($data)
        );
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, int $id): int
    {
        unset($data['school_id']);
        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = self::ident($col) . ' = ?';
        }
        $params = array_values($data);
        $params[] = $id;
        $where = ' WHERE `id` = ?';
        if (self::scoped($table)) {
            $where .= ' AND `school_id` = ?';
            $params[] = Tenant::id();
        }
        return self::run('UPDATE ' . self::ident($table) . ' SET ' . implode(', ', $sets) . $where, $params)->rowCount();
    }

    public static function delete(string $table, int $id): int
    {
        $params = [$id];
        $where = ' WHERE `id` = ?';
        if (self::scoped($table)) {
            $where .= ' AND `school_id` = ?';
            $params[] = Tenant::id();
        }
        return self::run('DELETE FROM ' . self::ident($table) . $where, $params)->rowCount();
    }

    /** جلب سجل بالمعرّف ضمن المدرسة الحالية فقط */
    public static function find(string $table, int $id): ?array
    {
        if (!in_array($table, self::TENANT_TABLES, true)) {
            throw new \InvalidArgumentException('find() is for tenant tables');
        }
        return self::one('SELECT * FROM ' . self::ident($table) . ' WHERE `id` = ? AND `school_id` = ?', [$id, Tenant::id()]);
    }

    /** تنفيذ مجموعة عمليات كوحدة واحدة */
    public static function transaction(callable $fn)
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** نص بحث LIKE آمن (يُستخدم مع ESCAPE '!') */
    public static function like(string $q): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    }

    /** علامات IN (?, ?, ?) */
    public static function placeholders(array $items): string
    {
        return implode(', ', array_fill(0, max(1, count($items)), '?'));
    }
}
