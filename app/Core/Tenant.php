<?php
declare(strict_types=1);

namespace App\Core;

/**
 * المدرسة الحالية (المستأجر).
 * - مستخدم المدرسة: مدرسته فقط ولا يمكنه تغييرها.
 * - مالك المنصة: لا مدرسة (0) إلا إذا دخل مدرسة للدعم الفني (impersonate) ويُسجَّل ذلك.
 */
final class Tenant
{
    private static ?array $school = null;
    private static bool $loaded = false;

    public static function id(): int
    {
        $u = Auth::rawUser();
        if (!$u) {
            return 0;
        }
        if ((int) $u['role_id'] === Auth::OWNER) {
            return (int) ($_SESSION['impersonate'] ?? 0);
        }
        return (int) ($u['school_id'] ?? 0);
    }

    public static function school(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = self::id();
            self::$school = $id ? DB::one('SELECT * FROM schools WHERE id = ?', [$id]) : null;
        }
        return self::$school;
    }

    public static function reset(): void
    {
        self::$loaded = false;
        self::$school = null;
    }

    public static function impersonating(): bool
    {
        $u = Auth::rawUser();
        return $u && (int) $u['role_id'] === Auth::OWNER && !empty($_SESSION['impersonate']);
    }

    /** آخر يوم يحق فيه للمدرسة الاستخدام (null = غير محدود) */
    public static function validUntil(array $school): ?string
    {
        if ((int) ($school['is_exempt'] ?? 0) === 1) {
            return null;
        }
        $dates = array_filter([$school['trial_ends'] ?? null, $school['paid_until'] ?? null]);
        return $dates ? max($dates) : '1970-01-01';
    }

    /** بعد انتهاء الاشتراك: أيام «القراءة والتصدير» قبل القفل التام */
    public const GRACE_DAYS = 30;

    /**
     * حالة المدرسة: active | readonly | pending | suspended | expired
     *  readonly = انتهى الاشتراك منذ GRACE_DAYS يوماً أو أقل: تصفّح وطباعة وتصدير فقط، ولا أي تعديل.
     *  expired  = بعد ذلك: قفل تام حتى التجديد (البيانات محفوظة).
     */
    public static function state(?array $school): string
    {
        if (!$school) {
            return 'missing';
        }
        if ($school['status'] === 'pending') {
            return 'pending';
        }
        if ($school['status'] === 'suspended') {
            return 'suspended';
        }
        $until = self::validUntil($school);
        if ($until !== null && $until < today()) {
            return self::lockDate($school) >= today() ? 'readonly' : 'expired';
        }
        return 'active';
    }

    /** آخر يوم في وضع القراءة فقط (null = غير محدود) */
    public static function lockDate(array $school): ?string
    {
        $until = self::validUntil($school);
        return $until === null ? null : date('Y-m-d', strtotime($until . ' +' . self::GRACE_DAYS . ' days'));
    }

    /** هل المدرسة الحالية في وضع القراءة فقط؟ (للقوالب: إخفاء أزرار التعديل وإظهار الشريط) */
    public static function readOnly(): bool
    {
        return self::id() > 0 && !self::impersonating() && self::state(self::school()) === 'readonly';
    }

    public static function daysLeft(array $school): ?int
    {
        $until = self::validUntil($school);
        if ($until === null) {
            return null;
        }
        return (int) floor((strtotime($until) - strtotime(today())) / 86400);
    }
}
