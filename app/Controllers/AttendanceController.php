<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Validator;
use App\Models\ClassRoom;
use App\Models\Curriculum;
use App\Models\Student;

final class AttendanceController extends Controller
{
    /** رموز الفترات المخزّنة (تُعرض مترجمة عبر period_name): الأساسي بالفترة، والإعدادي والثانوي بالحصة s1..s8 */
    public const PERIODS = ['day', 'am', 'pm'];
    public const SESSIONS = 8;
    public const STATUSES = ['absent' => 'att.absent', 'excused' => 'att.excused', 'late' => 'att.late'];
    public const STAFF_STATUSES = ['present' => 'att.present', 'absent' => 'att.absent', 'excused' => 'att.excused', 'late' => 'att.late'];

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function statuses(): array
    {
        return array_map(static fn($k) => __($k), self::STATUSES);
    }

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function staffStatuses(): array
    {
        return array_map(static fn($k) => __($k), self::STAFF_STATUSES);
    }

    /** الفترات المتاحة لقسم: الأساسي بالفترة، الإعدادي والثانوي بالحصة */
    public static function periodsFor(?array $class): array
    {
        if ($class && !Curriculum::isPrimary($class['level_code'] ?? null)) {
            $out = [];
            for ($i = 1; $i <= self::SESSIONS; $i++) {
                $out[] = 's' . $i;
            }
            return array_merge(['day'], $out);
        }
        return self::PERIODS;
    }

    private function filters(): array
    {
        $status = $this->query('status', '');
        return [
            'from'     => $this->queryDate('from') ?? date('Y-m-01'),
            'to'       => $this->queryDate('to') ?? today(),
            'class_id' => $this->queryInt('class_id'),
            'status'   => array_key_exists((string) $status, self::STATUSES) ? $status : '',
            'q'        => mb_substr((string) $this->query('q', ''), 0, 80),
        ];
    }

    private function where(array $f): array
    {
        $w = ['a.school_id = ?', 'a.date BETWEEN ? AND ?'];
        $p = [sid(), $f['from'], $f['to']];
        if ($f['class_id']) {
            $w[] = 'e.class_id = ?';
            $p[] = $f['class_id'];
        }
        if ($f['status']) {
            $w[] = 'a.status = ?';
            $p[] = $f['status'];
        }
        if ($f['q'] !== '') {
            $w[] = "(s.full_name LIKE ? ESCAPE '!' OR CAST(s.school_number AS CHAR) LIKE ? ESCAPE '!')";
            $like = DB::like($f['q']);
            array_push($p, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    public function index(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        $base = "FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id
                 LEFT JOIN subjects sub ON sub.id = a.subject_id LEFT JOIN users u ON u.id = a.recorded_by WHERE $w";
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) $base", $p), 30);
        $this->view('attendance/index', [
            'pageTitle' => __('registre_des_absences'),
            'records'   => DB::all(
                "SELECT a.*, e.student_id, s.full_name, s.school_number, " . Student::WA_COLS . ", c.name AS class_name, " . subject_sql('sub') . " AS subject_name, u.full_name AS recorded_by_name
                 $base ORDER BY a.date DESC, c.name, s.full_name LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]
            ),
            'top'       => DB::all("SELECT s.id, s.full_name, c.name AS class_name, COUNT(*) AS n $base AND a.status <> 'late'
                                    GROUP BY s.id, s.full_name, c.name ORDER BY n DESC LIMIT 6", $p),
            'counts'    => array_column(DB::all("SELECT a.status, COUNT(*) AS n $base GROUP BY a.status", $p), 'n', 'status'),
            'classes'   => ClassRoom::forYear(),
            'f'         => $f,
            'pg'        => $pg,
        ]);
    }

    public function roll(): void
    {
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id', (int) ($classes[0]['id'] ?? 0));
        $class = $classId ? ClassRoom::find($classId) : null;
        $date = $this->queryDate('date') ?? today();
        $periods = self::periodsFor($class);
        $period = in_array($this->query('period'), $periods, true) ? $this->query('period') : $periods[0];
        $students = $class ? Student::byClass($classId) : [];
        $inactive = $class && !$students ? (int) DB::value('SELECT COUNT(*) FROM enrollments WHERE class_id = ? AND school_id = ?', [$classId, sid()]) : 0;
        $existing = [];
        $subjectId = null;
        if ($class) {
            foreach (DB::all(
                'SELECT e.student_id, a.note, a.status, a.subject_id FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id
                 WHERE a.school_id = ? AND a.date = ? AND a.period = ? AND e.class_id = ?',
                [sid(), $date, $period, $classId]
            ) as $r) {
                $existing[(int) $r['student_id']] = $r;
                $subjectId = $subjectId ?? $r['subject_id'];
            }
        }
        $this->view('attendance/roll', [
            'pageTitle' => __('saisie_des_absences'), 'classes' => $classes, 'class' => $class, 'students' => $students,
            'existing' => $existing, 'date' => $date, 'period' => $period, 'periods' => $periods, 'inactive' => $inactive,
            'secondary' => $class && !Curriculum::isPrimary($class['level_code'] ?? null),
            'plan' => $class ? Curriculum::planForClass($class) : [], 'subjectId' => (int) $subjectId,
        ]);
    }

    public function saveRoll(): void
    {
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0));
        $periods = self::periodsFor($class);
        [$d, $err] = Validator::make($_POST, [
            'date'   => 'required|date',
            'period' => 'required|in:' . implode(',', $periods),
        ]);
        if (!$class) {
            $err['class_id'] = __('classe_introuvable');
        }
        if (!$err && $d['date'] > today()) {
            $err['date'] = __('impossible_d_enregistrer_une_absence_a');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/attendance/roll');
        }
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        if ($subjectId && !in_array($subjectId, array_map('intval', array_column(Curriculum::planForClass($class), 'id')), true)) {
            $subjectId = 0;
        }
        $counts = self::storeRoll($class, $d['date'], $d['period'], $subjectId,
            is_array($_POST['status'] ?? null) ? $_POST['status'] : [], is_array($_POST['note'] ?? null) ? $_POST['note'] : []);
        $valid = $counts['total'];
        unset($counts['total']);
        Audit::log('update', 'attendance', (int) $class['id'], ['date' => $d['date'], 'period' => $d['period']] + $counts);
        $this->flash('success', sprintf(__('enregistre_d_absent_s_d_absence'),
            $counts['absent'], $counts['excused'], $counts['late'], $valid));
        $this->redirect('/attendance/roll', ['class_id' => $class['id'], 'date' => $d['date'], 'period' => $d['period']]);
    }

    /**
     * حفظ حصة/فترة لقسم: status[student_id] = present|absent|excused|late. مشترك بين المراقب والأستاذ.
     * @return array{absent:int,excused:int,late:int,total:int}
     */
    public static function storeRoll(array $class, string $date, string $period, int $subjectId, array $statuses, array $notes): array
    {
        // student_id (مفتاح النموذج) => enrollment_id، لتلاميذ هذا القسم فقط
        $valid = array_map('intval', array_column(Student::byClass((int) $class['id']), 'enrollment_id', 'id'));
        $counts = ['absent' => 0, 'excused' => 0, 'late' => 0];
        DB::transaction(function () use ($valid, $statuses, $notes, $date, $period, $subjectId, &$counts) {
            if ($valid) {
                DB::run(
                    'DELETE FROM attendance_students WHERE school_id = ? AND date = ? AND period = ? AND enrollment_id IN (' . DB::placeholders($valid) . ')',
                    [sid(), $date, $period, ...array_values($valid)]
                );
            }
            foreach ($valid as $stId => $enrId) {
                $st = is_string($statuses[$stId] ?? null) ? $statuses[$stId] : 'present';
                if (!array_key_exists($st, self::STATUSES)) {
                    continue;
                }
                $note = is_string($notes[$stId] ?? null) ? mb_substr(trim($notes[$stId]), 0, 255) : '';
                // إدراج أو تحديث: القيد الفريد (تسجيل، تاريخ، فترة) يمنع التكرار حتى مع نقرتين متزامنتين
                DB::run(
                    'INSERT INTO attendance_students (school_id, enrollment_id, date, period, status, subject_id, note, recorded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE status = VALUES(status), subject_id = VALUES(subject_id), note = VALUES(note), recorded_by = VALUES(recorded_by)',
                    [sid(), $enrId, $date, $period, $st, $subjectId ?: null, $note ?: null, Auth::id()]
                );
                $counts[$st]++;
            }
        });
        return $counts + ['total' => count($valid)];
    }

    public function destroy(int $id): void
    {
        $r = DB::find('attendance_students', $id) ?? $this->notFound();
        DB::delete('attendance_students', $id);
        Audit::log('delete', 'attendance', $id, ['enrollment_id' => $r['enrollment_id'], 'date' => $r['date']]);
        $this->flash('success', __('enregistrement_supprime'));
        $this->back('/attendance');
    }

    public function export(): void
    {
        $f = $this->filters();
        [$w, $p] = $this->where($f);
        $rows = DB::all(
            "SELECT a.date, a.period, a.status, a.note, s.full_name, s.school_number, c.name AS class_name, " . subject_sql('sub') . " AS subject_name
             FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id
             LEFT JOIN subjects sub ON sub.id = a.subject_id WHERE $w ORDER BY a.date DESC",
            $p
        );
        Audit::log('export', 'attendance');
        Csv::download('absences', [__('date'), __('periode_seance'), __('matiere'), __('statut'), __('matricule'), __('eleve'), __('classe'), __('remarque')], array_map(
            static fn($r) => [$r['date'], period_name((string) $r['period']), $r['subject_name'], self::statuses()[$r['status']] ?? $r['status'], $r['school_number'], $r['full_name'], $r['class_name'], $r['note']],
            $rows
        ));
    }

    // ------------------------------------------------------------------
    // التقرير الشهري للتلاميذ
    // ------------------------------------------------------------------
    private function month(): array
    {
        $m = (string) $this->query('month', date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m)) {
            $m = date('Y-m');
        }
        return [$m, $m . '-01', date('Y-m-t', strtotime($m . '-01'))];
    }

    public function report(): void
    {
        [$month, $from, $to] = $this->month();
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id', (int) ($classes[0]['id'] ?? 0));
        $class = $classId ? ClassRoom::find($classId) : null;
        $counts = [];
        if ($class) {
            foreach (DB::all(
                "SELECT e.student_id, a.status, COUNT(DISTINCT a.date) AS days, COUNT(*) AS n FROM attendance_students a
                 JOIN enrollments e ON e.id = a.enrollment_id
                 WHERE a.school_id = ? AND e.class_id = ? AND a.date BETWEEN ? AND ? GROUP BY e.student_id, a.status",
                [sid(), $classId, $from, $to]
            ) as $r) {
                $counts[(int) $r['student_id']][$r['status']] = ['days' => (int) $r['days'], 'n' => (int) $r['n']];
            }
        }
        $data = ['pageTitle' => __('rapport_mensuel_des_absences'), 'classes' => $classes, 'class' => $class, 'month' => $month,
            'students' => $class ? Student::byClass($classId) : [], 'counts' => $counts];
        $this->view($this->query('print') === '1' ? 'attendance/report_print' : 'attendance/report', $data, $this->query('print') === '1' ? 'print' : 'app');
    }

    /** إشعار غياب شهري لولي الأمر */
    public function notice(int $id): void
    {
        [$month, $from, $to] = $this->month();
        $student = Student::find($id) ?? $this->notFound();
        $rows = DB::all(
            'SELECT a.*, ' . subject_sql('sub') . ' AS subject_name FROM attendance_students a LEFT JOIN subjects sub ON sub.id = a.subject_id
             JOIN enrollments e ON e.id = a.enrollment_id
             WHERE e.student_id = ? AND a.school_id = ? AND a.date BETWEEN ? AND ? ORDER BY a.date, a.period',
            [$id, sid(), $from, $to]
        );
        $g = primary_guardian($student);
        $dates = array_values(array_unique(array_map(static fn($r) => $r['date'], array_filter($rows, static fn($r) => $r['status'] !== 'excused'))));
        $wa = $dates ? wa_link($g['phone'], fill_template((string) \App\Core\Settings::get('wa_absence'), [
            'guardian' => $g['name'], 'student' => $student['full_name'], 'class' => $student['class_name'],
            'date' => implode(__('p23'), $dates), 'school' => school_name(),
        ])) : null;
        $this->view('attendance/notice', ['pageTitle' => __('avis_d_absence'), 'student' => $student, 'rows' => $rows, 'month' => $month,
            'waLink' => $wa, 'backUrl' => url('/students/' . $id)], 'print');
    }

    // ------------------------------------------------------------------
    // غياب المعلمين والموظفين
    // ------------------------------------------------------------------
    public function staff(): void
    {
        $date = $this->queryDate('date') ?? today();
        [$month, $from, $to] = $this->month();
        $employees = DB::all('SELECT id, full_name, role, phone FROM employees WHERE school_id = ? AND archived_at IS NULL ORDER BY role, full_name', [sid()]);
        $existing = [];
        foreach (DB::all('SELECT employee_id, status, note FROM staff_attendance WHERE school_id = ? AND date = ?', [sid(), $date]) as $r) {
            $existing[(int) $r['employee_id']] = $r;
        }
        $summary = [];
        foreach (DB::all(
            "SELECT employee_id, status, COUNT(*) AS n FROM staff_attendance WHERE school_id = ? AND date BETWEEN ? AND ? AND status <> 'present'
             GROUP BY employee_id, status",
            [sid(), $from, $to]
        ) as $r) {
            $summary[(int) $r['employee_id']][$r['status']] = (int) $r['n'];
        }
        $data = ['pageTitle' => __('absences_du_personnel'), 'date' => $date, 'month' => $month, 'employees' => $employees,
            'existing' => $existing, 'summary' => $summary];
        $this->view($this->query('print') === '1' ? 'attendance/staff_print' : 'attendance/staff', $data, $this->query('print') === '1' ? 'print' : 'app');
    }

    public function saveStaff(): void
    {
        [$d, $err] = Validator::make($_POST, ['date' => 'required|date']);
        if (!$err && $d['date'] > today()) {
            $err['date'] = __('impossible_d_enregistrer_a_une_date');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/attendance/staff');
        }
        $valid = array_map('intval', array_column(DB::all('SELECT id FROM employees WHERE school_id = ? AND archived_at IS NULL', [sid()]), 'id'));
        $statuses = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
        $notes = is_array($_POST['note'] ?? null) ? $_POST['note'] : [];
        $n = 0;
        DB::transaction(function () use ($valid, $statuses, $notes, $d, &$n) {
            DB::run('DELETE FROM staff_attendance WHERE school_id = ? AND date = ?', [sid(), $d['date']]);
            foreach ($valid as $eid) {
                $st = is_string($statuses[$eid] ?? null) ? $statuses[$eid] : 'present';
                if (!array_key_exists($st, self::STAFF_STATUSES)) {
                    $st = 'present';
                }
                $note = is_string($notes[$eid] ?? null) ? mb_substr(trim($notes[$eid]), 0, 255) : '';
                DB::insert('staff_attendance', ['employee_id' => $eid, 'date' => $d['date'], 'status' => $st,
                    'note' => $note ?: null, 'recorded_by' => Auth::id()]);
                if ($st !== 'present') {
                    $n++;
                }
            }
        });
        Audit::log('update', 'attendance', null, ['staff_date' => $d['date'], 'not_present' => $n]);
        $this->flash('success', __('presence_du_personnel_enregistree_pour_l') . $d['date'] . ' (' . $n . __('non_present_s'));
        $this->redirect('/attendance/staff', ['date' => $d['date']]);
    }
}
