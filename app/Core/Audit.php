<?php
declare(strict_types=1);

namespace App\Core;

/** سجل النشاط: من فعل ماذا ومتى ومن أي عنوان (لا يُسجل أي كلمة مرور) */
final class Audit
{
    public const LABELS = [
        'login' => 'audit.action.login', 'logout' => 'audit.action.logout', 'login_failed' => 'audit.action.login_failed',
        'login_blocked' => 'audit.action.login_blocked', 'forbidden' => 'audit.action.forbidden',
        'create' => 'audit.action.create', 'update' => 'audit.action.update', 'delete' => 'audit.action.delete', 'password_change' => 'audit.action.password_change',
        'settings' => 'audit.action.settings', 'export' => 'audit.action.export', 'register' => 'audit.action.register',
        'impersonate' => 'audit.action.impersonate', 'activate' => 'audit.action.activate', 'suspend' => 'audit.action.suspend', 'subscription' => 'audit.action.subscription',
        'import' => 'audit.action.import', 'archive' => 'audit.action.archive', 'restore' => 'audit.action.restore', 'backup' => 'audit.action.backup', 'restore_backup' => 'audit.action.restore_backup',
        'unlock' => 'audit.action.unlock', 'lock' => 'audit.action.lock', 'denied' => 'audit.action.denied',
    ];

    public const ENTITIES = [
        'user' => 'audit.entity.user', 'student' => 'audit.entity.student', 'payment' => 'audit.entity.payment', 'expense' => 'audit.entity.expense',
        'salary' => 'audit.entity.salary', 'employee' => 'audit.entity.employee', 'attendance' => 'audit.entity.attendance', 'result' => 'audit.entity.result',
        'class' => 'audit.entity.class', 'year' => 'audit.entity.year', 'subject' => 'audit.entity.subject', 'settings' => 'audit.entity.settings', 'route' => 'audit.entity.route',
        'school' => 'audit.entity.school', 'platform' => 'audit.entity.platform', 'assignment' => 'audit.entity.assignment', 'grade_lock' => 'audit.entity.grade_lock',
    ];

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function labels(): array
    {
        return array_map(static fn($k) => __($k), self::LABELS);
    }

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function entities(): array
    {
        return array_map(static fn($k) => __($k), self::ENTITIES);
    }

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
