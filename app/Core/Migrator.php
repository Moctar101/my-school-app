<?php
declare(strict_types=1);

namespace App\Core;

/**
 * ترقيات قاعدة البيانات التلقائية بعد الإصدار 3.
 *
 * تعمل مرة واحدة عند أول طلب بعد رفع ملفات جديدة (يُحفظ رقم الإصدار في storage/cache/schema_version)،
 * وكل خطوة "آمنة للتكرار": تفحص information_schema قبل أي تعديل، ولا تحذف أي بيانات.
 * بديل يدوي: database/migrations/*.sql من phpMyAdmin.
 */
final class Migrator
{
    public const VERSION = 7;

    public static function ensure(): void
    {
        if (PHP_SAPI === 'cli' && !defined('MIGRATE_IN_CLI')) {
            return;
        }
        $marker = BASE_PATH . '/storage/cache/schema_version';
        if (is_file($marker) && (int) trim((string) @file_get_contents($marker)) >= self::VERSION) {
            return;
        }
        if ((config('db.driver') ?? 'mysql') !== 'mysql') {
            return;
        }
        $lock = @fopen(BASE_PATH . '/storage/cache/migrate.lock', 'c');
        if ($lock) {
            flock($lock, LOCK_EX);
        }
        try {
            clearstatcache(true, $marker);
            if (is_file($marker) && (int) trim((string) @file_get_contents($marker)) >= self::VERSION) {
                return;
            }
            // قاعدة لم تُرقَّ بعد إلى الإصدار 3: صفحة /upgrade هي المسؤولة
            if (!self::hasTable('schools') || !self::hasColumn('payments', 'school_id')) {
                return;
            }
            self::v4();
            self::v5();
            self::v6();
            self::v7();
            @file_put_contents($marker, (string) self::VERSION, LOCK_EX);
            Logger::info('schema migrated to v' . self::VERSION);
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    /** الإصدار 4: متطلبات المدارس الحرة الموريتانية */
    private static function v4(): void
    {
        // 1) الرقم الوطني اختياري (أغلب تلاميذ الأساسي بلا رقم وطني)
        if (self::columnNotNull('students', 'national_id')) {
            DB::run('ALTER TABLE `students` MODIFY `national_id` VARCHAR(10) NULL');
        }
        DB::run("UPDATE `students` SET `national_id` = NULL WHERE `national_id` = ''");

        // 2) رسوم خاصة بالقسم وبالتلميذ (تخفيض الإخوة، المنح، الإعفاء = 0)
        self::addColumn('classes', 'monthly_fee', 'DECIMAL(10,2) NULL');
        self::addColumn('students', 'monthly_fee', 'DECIMAL(10,2) NULL');
        self::addColumn('students', 'fee_note', 'VARCHAR(100) NULL');

        // 3) الدفعات: نوع الرسوم، طريقة الدفع (نقداً/بنكيلي/مصرفي/سداد…) ومرجع العملية، والدفع الجزئي
        self::addColumn('payments', 'fee_type', "VARCHAR(20) NOT NULL DEFAULT 'monthly'");
        self::addColumn('payments', 'method', 'VARCHAR(20) NULL');
        self::addColumn('payments', 'reference', 'VARCHAR(60) NULL');
        if (!self::hasIndex('payments', 'idx_payments_student_period')) {
            DB::run('ALTER TABLE `payments` ADD INDEX `idx_payments_student_period` (`student_id`, `period`)');
        }
        if (self::hasIndex('payments', 'uq_payment_month')) {
            DB::run('ALTER TABLE `payments` DROP INDEX `uq_payment_month`');
        }

        // 4) فهرس لتسريع ملف التلميذ وكشف الدرجات (عدد الغيابات)
        if (!self::hasIndex('attendance_students', 'idx_att_student_date')) {
            DB::run('ALTER TABLE `attendance_students` ADD INDEX `idx_att_student_date` (`student_id`, `date`)');
        }
    }

    /** الإصدار 5 (المرحلة 1): سجل تعديل النقاط بالقيم القديمة والجديدة */
    private static function v5(): void
    {
        DB::run("CREATE TABLE IF NOT EXISTS `grade_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `term` VARCHAR(10) NOT NULL,
  `exam_type` VARCHAR(20) NOT NULL,
  `old_score` DECIMAL(6,2) NULL,
  `new_score` DECIMAL(6,2) NULL,
  `user_id` INT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_gl_school` (`school_id`, `id`), KEY `idx_gl_student` (`school_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * الإصدار 6 (المرحلة 1): قيد فريد للغياب (تلميذ، تاريخ، فترة).
     * قبل إضافة القيد تُحذف التكرارات الموجودة وإلا فشلت الترقية:
     *  - يبقى أحدث سجل (أكبر id) وهو ما كانت تعرضه صفحة التسجيل أصلاً.
     *  - المحذوف يُنسخ أولاً إلى attendance_duplicates_backup (لا فقدان نهائي).
     *  - الفترة الفارغة (NULL في بيانات قديمة) تصبح '' لأن القيد الفريد لا يمنع تكرار NULL.
     */
    private static function v6(): void
    {
        if (self::hasIndex('attendance_students', 'uq_att_student_period')) {
            return;
        }
        DB::run("UPDATE `attendance_students` SET `period` = '' WHERE `period` IS NULL");
        if (!self::columnNotNull('attendance_students', 'period')) {
            DB::run("ALTER TABLE `attendance_students` MODIFY `period` VARCHAR(30) NOT NULL DEFAULT ''");
        }
        for ($attempt = 1; ; $attempt++) {
            $dupes = 'SELECT a.id FROM `attendance_students` a JOIN `attendance_students` b
                      ON b.student_id = a.student_id AND b.date = a.date AND b.period = a.period AND b.id > a.id';
            // المعرّفات تُجمع في PHP ثم يُحذف بها (MySQL 8 يرفض DELETE بشرط فرعي على الجدول نفسه)
            $ids = array_values(array_unique(array_map('intval', array_column(DB::all($dupes), 'id'))));
            if ($ids) {
                DB::run('CREATE TABLE IF NOT EXISTS `attendance_duplicates_backup` LIKE `attendance_students`');
                foreach (array_chunk($ids, 500) as $chunk) {
                    $in = DB::placeholders($chunk);
                    DB::run("INSERT IGNORE INTO `attendance_duplicates_backup` SELECT * FROM `attendance_students` WHERE id IN ($in)", $chunk);
                    DB::run("DELETE FROM `attendance_students` WHERE id IN ($in)", $chunk);
                }
                Logger::info('v6: removed ' . count($ids) . ' duplicate attendance rows (copied to attendance_duplicates_backup)');
            }
            try {
                DB::run('ALTER TABLE `attendance_students` ADD UNIQUE KEY `uq_att_student_period` (`student_id`, `date`, `period`)');
                return;
            } catch (\PDOException $e) {
                // تكرار جديد أُدرج بين الحذف والقيد (طلب متزامن): نعيد مرة واحدة
                if ($attempt >= 2) {
                    throw $e;
                }
            }
        }
    }

    /**
     * الإصدار 7 (المرحلة 1): التسجيل يُفعَّل فوراً بتجربة 14 يوماً.
     * تُغيَّر القيمة فقط إن بقيت على الافتراضي القديم (30)؛ قيمة اختارها المالك بنفسه لا تُمس.
     */
    private static function v7(): void
    {
        DB::run("UPDATE `settings` SET `setting_value` = '14' WHERE `school_id` = 0 AND `setting_key` = 'trial_days' AND `setting_value` = '30'");
    }

    // ------------------------------------------------------------------

    private static function hasTable(string $t): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t]) > 0;
    }

    private static function hasColumn(string $t, string $c): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]) > 0;
    }

    private static function columnNotNull(string $t, string $c): bool
    {
        return DB::value('SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]) === 'NO';
    }

    private static function hasIndex(string $t, string $i): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$t, $i]) > 0;
    }

    private static function addColumn(string $t, string $c, string $def): void
    {
        if (!preg_match('/^\w+$/', $t . $c)) {
            throw new \InvalidArgumentException('Invalid identifier');
        }
        if (!self::hasColumn($t, $c)) {
            DB::run("ALTER TABLE `$t` ADD COLUMN `$c` $def");
        }
    }
}
