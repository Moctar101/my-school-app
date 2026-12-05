<?php
declare(strict_types=1);

namespace App\Core;

/**
 * ترقيات قاعدة البيانات بعد الإطلاق.
 *
 * database/schema.sql يمثّل دائماً البنية الكاملة الحالية (الإصدار BASELINE ثم ما بعده).
 * عند أي تعديل على البنية بعد الإطلاق:
 *   1) أضف دالة vN() هنا (آمنة للتكرار: تفحص information_schema قبل أي تعديل، ولا تحذف بيانات)،
 *      واستدعها في ensure()، وارفع VERSION إلى N.
 *   2) طبّق التعديل نفسه في database/schema.sql (للتثبيت الجديد).
 *   3) أضف اختباراً في tests/ يحمّل البنية السابقة ويتحقق من الترقية.
 * تعمل الترقية مرة واحدة عند أول طلب بعد رفع الملفات (رقم الإصدار في storage/cache/schema_version).
 */
final class Migrator
{
    /** بنية المرحلة 2-أ (schema.sql) */
    public const BASELINE = 10;
    public const VERSION = 13;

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
            if (!self::hasTable('enrollments')) {
                // قاعدة أقدم من البنية الحالية (قبل الإطلاق): يجب إعادة إنشائها من database/schema.sql
                Logger::info('ERROR: database is older than schema baseline ' . self::BASELINE . ': recreate it from database/schema.sql');
                return;
            }
            // ترقيات ما بعد الإطلاق تُستدعى هنا بالترتيب
            self::v11();
            self::v12();
            self::v13();
            @file_put_contents($marker, (string) self::VERSION, LOCK_EX);
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    /** 2-ب: أجهزة «تذكرني» (رمز مجزّأ: selector علني + validator مجزّأ) */
    private static function v11(): void
    {
        if (!self::hasTable('remember_tokens')) {
            DB::run(self::REMEMBER_DDL);
        }
    }

    /** 2-ب: لغة واجهة كل مستخدم (ar | fr) */
    private static function v12(): void
    {
        self::addColumn('users', 'locale', "VARCHAR(5) NOT NULL DEFAULT 'ar' AFTER `is_tester`");
        // الفترات كانت نصاً عربياً؛ تصبح رموزاً مستقلة عن اللغة (day/am/pm/s1..s8)
        foreach (['اليوم كاملاً' => 'day', 'الفترة الصباحية' => 'am', 'الفترة المسائية' => 'pm'] as $old => $new) { // i18n-data
            DB::run('UPDATE attendance_students SET period = ? WHERE period = ?', [$new, $old]);
        }
        for ($i = 1; $i <= 12; $i++) {
            DB::run('UPDATE attendance_students SET period = ? WHERE period = ?', ['s' . $i, 'الحصة ' . $i]); // i18n-data
        }
    }

    /** 2-ب (3): أسماء المواد بالفرنسية للكشوف: تُملأ الفارغة من القالب، وتُحدَّث الأسماء الافتراضية القديمة */
    private static function v13(): void
    {
        $old = ['islamic' => 'Éducation islamique', 'civic' => 'Éducation civique', 'arabic' => 'Langue arabe', 'french' => 'Langue française',
            'english' => 'Langue anglaise', 'hg' => 'Histoire-géographie', 'pc' => 'Physique-chimie', 'svt' => 'Sciences de la vie et de la terre'];
        foreach (\App\Models\Curriculum::SUBJECTS as $key => [$ar, $fr, $aliases]) {
            $names = array_merge([$ar], $aliases);
            $in = implode(',', array_fill(0, count($names), '?'));
            DB::run("UPDATE subjects SET name_fr = ? WHERE name_ar IN ($in) AND (name_fr IS NULL OR name_fr = '' OR name_fr = ?)",
                array_merge([$fr], $names, [$old[$key] ?? $fr]));
        }
    }

    public const REMEMBER_DDL = "CREATE TABLE `remember_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `selector` CHAR(24) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `device` VARCHAR(120) NOT NULL DEFAULT '',
  `ua_hash` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL,
  `last_used_at` DATETIME NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_rt_selector` (`selector`), KEY `idx_rt_user` (`user_id`),
  CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    // ------------------------------------------------------------------
    // أدوات للترقيات القادمة

    public static function hasTable(string $t): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t]) > 0;
    }

    public static function hasColumn(string $t, string $c): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]) > 0;
    }

    public static function hasIndex(string $t, string $i): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$t, $i]) > 0;
    }

    public static function addColumn(string $t, string $c, string $def): void
    {
        if (!preg_match('/^\w+$/', $t . $c)) {
            throw new \InvalidArgumentException('Invalid identifier');
        }
        if (!self::hasColumn($t, $c)) {
            DB::run("ALTER TABLE `$t` ADD COLUMN `$c` $def");
        }
    }
}
