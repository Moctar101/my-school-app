<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Models\Backup;
use App\Models\School;

/**
 * النسخ الاحتياطي لكل مدرسة:
 *  - المدير: ينزّل ملفاً واحداً بكل بيانات مدرسته (/backup).
 *  - مالك المنصة: يسترجع نسخة في مدرستها فقط، بعد معاينة وتأكيد بكتابة رمز المدرسة.
 */
final class BackupController extends Controller
{
    /** ترتيب العرض: الأهم أولاً */
    public const LABELS = [
        'students' => 'التلاميذ', 'enrollments' => 'التسجيلات', 'classes' => 'الأقسام', 'subjects' => 'المواد',
        'results' => 'الدرجات', 'attendance_students' => 'الغياب', 'payments' => 'الدفعات', 'expenses' => 'المصاريف',
        'salaries' => 'الرواتب', 'employees' => 'الموظفون', 'users' => 'الحسابات', 'teacher_assignments' => 'الإسنادات',
        'subject_plans' => 'خطط المواد', 'staff_attendance' => 'حضور الموظفين', 'grade_log' => 'سجل النقاط',
        'expense_categories' => 'تصنيفات المصاريف', 'school_years' => 'السنوات الدراسية', 'settings' => 'الإعدادات',
    ];

    // ---------------- المدير: التنزيل ----------------

    public function index(): void
    {
        $counts = [];
        foreach (School::DATA_TABLES as $t) {
            $counts[$t] = (int) DB::value("SELECT COUNT(*) FROM `$t` WHERE school_id = ?", [sid()]);
        }
        $this->view('backup/index', ['pageTitle' => 'النسخة الاحتياطية', 'counts' => $counts, 'labels' => self::LABELS, 'zip' => class_exists(\ZipArchive::class)]);
    }

    public function download(): void
    {
        @set_time_limit(120);
        [$tmp, $name, $type] = Backup::build(sid());
        Audit::log('backup', 'school', sid(), ['file' => $name, 'size' => filesize($tmp)]);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    // ---------------- المالك: الاسترجاع ----------------

    private function school(int $id): array
    {
        return DB::one('SELECT * FROM schools WHERE id = ?', [$id]) ?? $this->notFound('المدرسة غير موجودة.');
    }

    private function tmpPath(int $id, string $token): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $p = Backup::tmpDir() . '/restore-' . $id . '-' . $token . '.bin';
        return is_file($p) ? $p : null;
    }

    /** رفع الملف ⇒ حفظ مؤقت ⇒ صفحة المعاينة */
    public function upload(int $id): void
    {
        $this->school($id);
        $f = $_FILES['file'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $this->flash('danger', 'اختر ملف النسخة الاحتياطية (zip أو json.gz).');
            $this->redirect('/platform/schools/' . $id);
        }
        $token = bin2hex(random_bytes(16));
        $dest = Backup::tmpDir() . '/restore-' . $id . '-' . $token . '.bin';
        if (!move_uploaded_file((string) $f['tmp_name'], $dest)) {
            $this->flash('danger', 'تعذر حفظ الملف المؤقت.');
            $this->redirect('/platform/schools/' . $id);
        }
        $this->redirect('/platform/schools/' . $id . '/restore', ['t' => $token]);
    }

    public function preview(int $id): void
    {
        $s = $this->school($id);
        $token = (string) $this->query('t', '');
        $path = $this->tmpPath($id, $token);
        $error = null;
        $read = null;
        $chk = ['problems' => [], 'counts' => []];
        if (!$path) {
            $error = 'انتهت صلاحية الملف المؤقت. ارفع النسخة من جديد.';
        } else {
            try {
                $read = Backup::read($path);
                $chk = Backup::check($read['data'], $id);
            } catch (\RuntimeException $e) {
                $error = $e->getMessage();
            }
        }
        $current = [];
        foreach (School::DATA_TABLES as $t) {
            $current[$t] = (int) DB::value("SELECT COUNT(*) FROM `$t` WHERE school_id = ?", [$id]);
        }
        $this->view('backup/restore', [
            'pageTitle' => 'استرجاع نسخة — ' . $s['name'], 's' => $s, 'token' => $token, 'error' => $error,
            'meta' => $read ? ['school' => $read['data']['school'], 'created_at' => $read['data']['created_at'] ?? '', 'files' => count($read['files'])] : null,
            'problems' => $chk['problems'], 'counts' => $chk['counts'], 'current' => $current, 'labels' => self::LABELS,
        ]);
    }

    public function confirm(int $id): void
    {
        $s = $this->school($id);
        $token = (string) ($_POST['t'] ?? '');
        $path = $this->tmpPath($id, $token);
        $back = '/platform/schools/' . $id;
        if (!$path) {
            $this->flash('danger', 'انتهت صلاحية الملف المؤقت. ارفع النسخة من جديد.');
            $this->redirect($back);
        }
        if (mb_strtolower(trim((string) ($_POST['confirm_code'] ?? ''))) !== mb_strtolower((string) $s['code'])) {
            $this->flash('danger', 'للتأكيد اكتب رمز المدرسة «' . $s['code'] . '» كما هو.');
            $this->redirect($back . '/restore', ['t' => $token]);
        }
        @set_time_limit(120);
        try {
            $read = Backup::read($path);
            $r = Backup::restore($read['data'], $read['files'], $id);
        } catch (\Throwable $e) {
            $this->flash('danger', "لم يُسترجع شيء، والبيانات الحالية كما هي.\n" . ($e instanceof \RuntimeException ? $e->getMessage() : 'خطأ في القاعدة.'));
            \App\Core\Logger::exception($e);
            $this->redirect($back . '/restore', ['t' => $token]);
        }
        @unlink($path);
        Audit::log('restore_backup', 'school', $id, ['created_at' => $read['data']['created_at'] ?? '', 'rows' => array_sum($r['tables']), 'files' => $r['files']], $id);
        $this->flash('success', 'استُرجعت النسخة: ' . array_sum($r['tables']) . ' سطراً و' . $r['files'] . ' ملفاً.');
        $this->redirect($back);
    }
}
