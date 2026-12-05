<?php
declare(strict_types=1);

namespace App\Core;

/**
 * إعدادات كل مدرسة (جدول settings) وإعدادات المنصة (جدول platform_settings، يُشار إليها بالمعرّف 0).
 */
final class Settings
{
    public const DEFAULTS = [
        'school_name'       => '',
        'school_name_fr'    => '',
        'school_slogan'     => '',
        'school_phone'      => '',
        'school_address'    => '',
        'dren'              => '',
        'iden'              => '',
        'current_year_id'   => '',
        'year_start_month'  => '10',
        'year_months_count' => '9',
        'monthly_fee'       => '0',
        'late_day'          => '5',
        'grade_scale'       => '20',   // سلّم معدل التعليم الأساسي (10 أو 20)
        'primary_pass'      => '',     // معدل النجاح في الأساسي (فارغ = نصف السلّم)
        'secondary_pass'    => '10',   // معدل النجاح في الثانوي من 20
        'comp_weight'       => '2',    // وزن الامتحان مقابل معدل الفروض في الثانوي
        // أوزان الفصول في المعدل السنوي (الافتراضي متوسط بسيط 1/1/1)
        'term_w1'           => '1',
        'term_w2'           => '1',
        'term_w3'           => '1',
        'director_name'     => '',
        // الحذف النهائي للتلاميذ والموظفين المؤرشفين متاح للمدير بعد هذه المدة (بالأيام)
        'purge_after_days'  => '30',
        'grade_lock_1'      => '',   // تاريخ قفل نقاط الفصل للأساتذة (فارغ = مفتوح)
        'grade_lock_2'      => '',
        'grade_lock_3'      => '',
        'logo_file'         => '',
        // لغة كشوف الدرجات لكل مرحلة: ar | fr | bi (ثنائي)
        'transcript_lang_primary'   => 'bi',
        'transcript_lang_secondary' => 'ar',
        'tt_days'           => '1,2,3,4,5',   // أيام الدراسة في جدول الحصص (1 = الاثنين … 7 = الأحد)
        // رسالة تذكير الأولياء عبر واتساب
        'wa_reminder'       => '@tpl.wa_reminder',   // «@مفتاح» = نص افتراضي مترجم بلغة الواجهة
        'wa_absence'        => '@tpl.wa_absence',
    ];

    public const PLATFORM_DEFAULTS = [
        'platform_name'       => '@platform.name',
        'platform_phone'      => '',
        'platform_whatsapp'   => '',
        'platform_email'      => '',
        'trial_days'          => '14',
        'price_text'          => '',
        'registration_open'   => '1',
        'maintenance'         => '0',
        'maintenance_message' => '@platform.maintenance',
        'announcement'        => '',
        'logo_file'           => '',
        'demo_password'       => '',   // كلمة مرور حسابات مدرسة العرض (تُعرض للمالك فقط)
    ];

    /** @var array<int,array> */
    private static array $cache = [];

    /** تفريغ ذاكرة الإعدادات (بعد استرجاع نسخة احتياطية مثلاً) */
    public static function flush(): void
    {
        self::$cache = [];
    }

    public static function all(?int $schoolId = null): array
    {
        $sid = $schoolId ?? Tenant::id();
        if (!isset(self::$cache[$sid])) {
            $data = $sid === 0 ? self::PLATFORM_DEFAULTS : self::DEFAULTS;
            if ($sid > 0) {
                $school = DB::one('SELECT name FROM schools WHERE id = ?', [$sid]);
                $data['school_name'] = (string) ($school['name'] ?? '');
            }
            try {
                $rows = $sid === 0 ? DB::all('SELECT setting_key, setting_value FROM platform_settings')
                    : DB::all('SELECT setting_key, setting_value FROM settings WHERE school_id = ?', [$sid]);
                foreach ($rows as $r) {
                    if ($r['setting_value'] !== null && $r['setting_value'] !== '') {
                        $data[$r['setting_key']] = (string) $r['setting_value'];
                    }
                }
            } catch (\PDOException $e) {
                // قاعدة غير مهيأة بعد
            }
            $defaults = $sid === 0 ? self::PLATFORM_DEFAULTS : self::DEFAULTS;
            foreach ($data as $k => $v) {
                // قيمة محفوظة تطابق النص الافتراضي بإحدى اللغتين (حُفظت كما هي من صفحة الإعدادات) ⇒ تُترجم كالافتراضي
                if (is_string($v) && self::isDefaultText($defaults[$k] ?? null, $v)) {
                    $v = $data[$k] = (string) $defaults[$k];
                }
                if (is_string($v) && str_starts_with($v, '@') && preg_match('/^@[a-z_.]+$/', $v)) {
                    $data[$k] = __(substr($v, 1));
                }
            }
            self::$cache[$sid] = $data;
        }
        return self::$cache[$sid];
    }

    public static function get(string $key, $default = null, ?int $schoolId = null)
    {
        $v = self::all($schoolId)[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function platform(string $key, $default = null)
    {
        return self::get($key, $default, 0);
    }

    /** هل النص هو القيمة الافتراضية المترجمة (بالعربية أو الفرنسية) لإعداد افتراضيه «@مفتاح»؟ */
    private static function isDefaultText(mixed $default, string $value): bool
    {
        if (!is_string($default) || !str_starts_with($default, '@') || $value === '' || $value === $default) {
            return false;
        }
        $norm = static fn(string $s): string => trim(str_replace("\r\n", "\n", $s));
        foreach (array_keys(Lang::LOCALES) as $l) {
            if ($norm($value) === $norm(Lang::get(substr($default, 1), [], $l))) {
                return true;
            }
        }
        return false;
    }

    public static function set(string $key, string $value, ?int $schoolId = null): void
    {
        $sid = $schoolId ?? Tenant::id();
        $allowed = $sid === 0 ? self::PLATFORM_DEFAULTS : self::DEFAULTS;
        if (!array_key_exists($key, $allowed)) {
            throw new \InvalidArgumentException('Unknown setting');
        }
        // النص الافتراضي كما هو ⇒ لا يُخزَّن، فيبقى مترجماً حسب لغة كل مستخدم
        if (self::isDefaultText($allowed[$key], $value)) {
            $value = '';
        }
        if ($sid > 0 && $key === 'school_name') {
            DB::run('UPDATE schools SET name = ? WHERE id = ?', [$value, $sid]);
        }
        if ($sid === 0) {
            DB::run('INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
        } else {
            DB::run('INSERT INTO settings (school_id, setting_key, setting_value) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$sid, $key, $value]);
        }
        unset(self::$cache[$sid]);
    }
}
