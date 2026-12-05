<?php
declare(strict_types=1);

namespace App\Core;

/** سجل النشاط: من فعل ماذا ومتى ومن أي عنوان (لا يُسجل أي كلمة مرور) */
final class Audit
{
    public const LABELS = [
        'login' => 'تسجيل دخول', 'logout' => 'تسجيل خروج', 'login_failed' => 'محاولة دخول فاشلة',
        'login_blocked' => 'حظر مؤقت بعد محاولات فاشلة', 'forbidden' => 'محاولة وصول غير مسموح',
        'create' => 'إضافة', 'update' => 'تعديل', 'delete' => 'حذف', 'password_change' => 'تغيير كلمة المرور',
        'settings' => 'تعديل الإعدادات', 'export' => 'تصدير بيانات', 'register' => 'تسجيل مدرسة جديدة',
        'impersonate' => 'دخول المالك للدعم الفني', 'activate' => 'تفعيل', 'suspend' => 'إيقاف', 'subscription' => 'اشتراك',
        'import' => 'استيراد من ملف', 'archive' => 'أرشفة', 'restore' => 'استرجاع من الأرشيف', 'backup' => 'نسخة احتياطية', 'restore_backup' => 'استرجاع نسخة احتياطية',
        'unlock' => 'إذن تعديل بعد القفل', 'lock' => 'سحب إذن التعديل', 'denied' => 'رفض (نقاط مقفلة)',
    ];

    public const ENTITIES = [
        'user' => 'مستخدم', 'student' => 'تلميذ', 'payment' => 'دفعة', 'expense' => 'مصروف',
        'salary' => 'راتب', 'employee' => 'موظف', 'attendance' => 'غياب', 'result' => 'نتيجة',
        'class' => 'قسم', 'year' => 'سنة دراسية', 'subject' => 'مادة', 'settings' => 'الإعدادات', 'route' => 'صفحة',
        'school' => 'مدرسة', 'platform' => 'المنصة', 'assignment' => 'إسناد مادة', 'grade_lock' => 'قفل النقاط',
    ];

    public static function log(string $action, string $entity, ?int $entityId = null, array $details = [], $schoolId = false): void
    {
        try {
            if ($schoolId === false) {
                $schoolId = Tenant::id() ?: null;
            }
            if (Tenant::impersonating()) {
                $details['by_owner'] = true;
            }
            DB::insert('audit_log', [
                'school_id'  => $schoolId === null ? null : (int) $schoolId,
                'user_id'    => $_SESSION['auth']['id'] ?? null,
                'action'     => substr($action, 0, 40),
                'entity'     => substr($entity, 0, 40),
                'entity_id'  => $entityId,
                'details'    => $details ? mb_substr((string) json_encode($details, JSON_UNESCAPED_UNICODE), 0, 1000) : null,
                'ip'         => client_ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            Logger::info('audit failed: ' . $e->getMessage());
        }
    }
}
