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
        'students' => 'table.students', 'enrollments' => 'table.enrollments', 'classes' => 'table.classes', 'subjects' => 'table.subjects',
        'results' => 'table.results', 'attendance_students' => 'table.attendance_students', 'payments' => 'table.payments', 'expenses' => 'table.expenses',
        'salaries' => 'table.salaries', 'employees' => 'table.employees', 'users' => 'table.users', 'teacher_assignments' => 'table.teacher_assignments',
        'subject_plans' => 'table.subject_plans', 'staff_attendance' => 'table.staff_attendance', 'grade_log' => 'table.grade_log',
        'expense_categories' => 'table.expense_categories', 'school_years' => 'table.school_years', 'settings' => 'table.settings',
        'tt_entries' => 'table.tt_entries', 'tt_hours' => 'table.tt_hours', 'tt_unavailable' => 'table.tt_unavailable', 'tt_periods' => 'table.tt_periods',
    ];

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function labels(): array
    {
        return array_map(static fn($k) => __($k), self::LABELS);
    }

    // ---------------- المدير: التنزيل ----------------

    public function index(): void
    {
        $counts = [];
        foreach (School::DATA_TABLES as $t) {
            $counts[$t] = (int) DB::value("SELECT COUNT(*) FROM `$t` WHERE school_id = ?", [sid()]);
        }
        $this->view('backup/index', ['pageTitle' => __('sauvegarde'), 'counts' => $counts, 'labels' => self::labels(), 'zip' => \App\Core\Spreadsheet::zip()]);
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
        return DB::one('SELECT * FROM schools WHERE id = ?', [$id]) ?? $this->notFound(__('etablissement_introuvable'));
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
            $this->flash('danger', __('choisissez_le_fichier_de_sauvegarde_zip'));
            $this->redirect('/platform/schools/' . $id);
        }
        $token = bin2hex(random_bytes(16));
        $dest = Backup::tmpDir() . '/restore-' . $id . '-' . $token . '.bin';
        if (!move_uploaded_file((string) $f['tmp_name'], $dest)) {
            $this->flash('danger', __('impossible_d_enregistrer_le_fichier_temp'));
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
            $error = __('le_fichier_temporaire_a_expire_televerse');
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
            'pageTitle' => __('restaurer_une_sauvegarde') . $s['name'], 's' => $s, 'token' => $token, 'error' => $error,
            'meta' => $read ? ['school' => $read['data']['school'], 'created_at' => $read['data']['created_at'] ?? '', 'files' => count($read['files'])] : null,
            'problems' => $chk['problems'], 'counts' => $chk['counts'], 'current' => $current, 'labels' => self::labels(),
        ]);
    }

    public function confirm(int $id): void
    {
        $s = $this->school($id);
        $token = (string) ($_POST['t'] ?? '');
        $path = $this->tmpPath($id, $token);
        $back = '/platform/schools/' . $id;
        if (!$path) {
            $this->flash('danger', __('le_fichier_temporaire_a_expire_televerse'));
            $this->redirect($back);
        }
        if (mb_strtolower(trim((string) ($_POST['confirm_code'] ?? ''))) !== mb_strtolower((string) $s['code'])) {
            $this->flash('danger', __('pour_confirmer_saisissez_le_code_de') . $s['code'] . __('tel_quel'));
            $this->redirect($back . '/restore', ['t' => $token]);
        }
        @set_time_limit(120);
        try {
            $read = Backup::read($path);
            $r = Backup::restore($read['data'], $read['files'], $id);
        } catch (\Throwable $e) {
            $this->flash('danger', __('rien_n_a_ete_restaure_les') . ($e instanceof \RuntimeException ? $e->getMessage() : __('erreur_de_base_de_donnees')));
            \App\Core\Logger::exception($e);
            $this->redirect($back . '/restore', ['t' => $token]);
        }
        @unlink($path);
        Audit::log('restore_backup', 'school', $id, ['created_at' => $read['data']['created_at'] ?? '', 'rows' => array_sum($r['tables']), 'files' => $r['files']], $id);
        $this->flash('success', __('sauvegarde_restauree') . array_sum($r['tables']) . __('lignes_et') . $r['files'] . __('fichier_s'));
        $this->redirect($back);
    }
}
