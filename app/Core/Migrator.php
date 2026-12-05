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
    public const VERSION = 10;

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
            // ترقيات ما بعد الإطلاق تُستدعى هنا بالترتيب، مثلاً: self::v11();
            @file_put_contents($marker, (string) self::VERSION, LOCK_EX);
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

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
