<?php
declare(strict_types=1);

namespace App\Core;

/**
 * إعدادات كل مدرسة (school_id = المدرسة الحالية) وإعدادات المنصة (school_id = 0).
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
        'logo_file'         => '',
        // رسالة تذكير الأولياء عبر واتساب
        'wa_reminder'       => 'السلام عليكم {guardian}، نذكّركم بأن رسوم التلميذ(ة) {student} ({class}) لشهر {months} لم تُسدَّد بعد. المبلغ المتبقي: {amount}. شكراً لتعاونكم — {school}',
        'wa_absence'        => 'السلام عليكم {guardian}، نُعلمكم بغياب التلميذ(ة) {student} ({class}) بتاريخ {date}. نرجو التواصل مع الإدارة — {school}',
    ];

    public const PLATFORM_DEFAULTS = [
        'platform_name'       => 'منصة تسيير المدارس',
        'platform_phone'      => '',
        'platform_whatsapp'   => '',
        'platform_email'      => '',
        'trial_days'          => '14',
        'price_text'          => '',
        'registration_open'   => '1',
        'maintenance'         => '0',
        'maintenance_message' => 'المنصة في صيانة قصيرة، نعود قريباً.',
        'announcement'        => '',
        'logo_file'           => '',
    ];

    /** @var array<int,array> */
    private static array $cache = [];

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
                foreach (DB::all('SELECT setting_key, setting_value FROM settings WHERE school_id = ?', [$sid]) as $r) {
                    if ($r['setting_value'] !== null && $r['setting_value'] !== '') {
                        $data[$r['setting_key']] = (string) $r['setting_value'];
                    }
                }
            } catch (\PDOException $e) {
                // قبل تشغيل سكربت الترقية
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

    public static function set(string $key, string $value, ?int $schoolId = null): void
    {
        $sid = $schoolId ?? Tenant::id();
        $allowed = $sid === 0 ? self::PLATFORM_DEFAULTS : self::DEFAULTS;
        if (!array_key_exists($key, $allowed)) {
            throw new \InvalidArgumentException('Unknown setting');
        }
        if ($sid > 0 && $key === 'school_name') {
            DB::run('UPDATE schools SET name = ? WHERE id = ?', [$value, $sid]);
        }
        $exists = (int) DB::value('SELECT COUNT(*) FROM settings WHERE school_id = ? AND setting_key = ?', [$sid, $key]);
        if ($exists) {
            DB::run('UPDATE settings SET setting_value = ? WHERE school_id = ? AND setting_key = ?', [$value, $sid, $key]);
        } else {
            DB::run('INSERT INTO settings (school_id, setting_key, setting_value) VALUES (?, ?, ?)', [$sid, $key, $value]);
        }
        unset(self::$cache[$sid]);
    }
}
