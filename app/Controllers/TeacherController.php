<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Validator;
use App\Core\View;
use App\Models\ClassRoom;
use App\Models\Curriculum;
use App\Models\Result;
use App\Models\Student;
use App\Models\Teacher;

/**
 * مساحة الأستاذ (للهاتف أولاً): أقسامه ومواده فقط.
 *  - غياب الحصة: القسم ← المادة ← الحصة ← الغائبون، ثم زر واتساب لولي كل غائب.
 *  - إدخال درجات مواده فقط، مع قفل النقاط بعد تاريخ يحدده المدير.
 * لا مالية ولا بيانات أولياء، إلا هاتف ولي التلميذ الغائب (رابط واتساب بعد حفظ الحصة).
 */
final class TeacherController extends Controller
{
    private function me(): array
    {
        $me = Teacher::me();
        if (!$me) {
            View::error(403, __('votre_compte_n_est_lie_a'));
            exit;
        }
        return $me;
    }

    private function deny(): never
    {
        View::error(403, __('cette_classe_ou_cette_matiere_ne'));
        exit;
    }

    /** القسم والمادة من الطلب، بشرط أن يكونا من إسنادات الأستاذ (وإلا 403) */
    private function pick(array $mine, array $src): array
    {
        $classId = (int) ($src['class_id'] ?? 0);
        $subjectId = (int) ($src['subject_id'] ?? 0);
        // قائمة الاختيار ترسل رقم الإسناد (a) = قسم + مادة معاً
        if (!empty($src['a'])) {
            $found = array_values(array_filter($mine, static fn($x) => (int) $x['id'] === (int) $src['a']));
            if (!$found) {
                $this->deny();
            }
            $classId = (int) $found[0]['class_id'];
            $subjectId = (int) $found[0]['subject_id'];
        }
        if (!$classId && !$subjectId && $mine) {
            $classId = (int) $mine[0]['class_id'];
            $subjectId = (int) $mine[0]['subject_id'];
        } elseif ($classId && !$subjectId) {
            foreach ($mine as $a) {
                if ((int) $a['class_id'] === $classId) {
                    $subjectId = (int) $a['subject_id'];
                    break;
                }
            }
        }
        if (!$classId) {
            return [null, null, null, null];
        }
        $assign = Teacher::assignment((int) $this->me()['id'], $classId, $subjectId);
        $class = $assign ? ClassRoom::find($classId) : null;
        if (!$assign || !$class) {
            $this->deny();
        }
        $subject = null;
        foreach (Curriculum::planForClass($class) as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$subject) {
            $this->deny();
        }
        return [$assign, $class, $subject, $subjectId];
    }

    public function home(): void
    {
        $me = $this->me();
        $mine = Teacher::assignments((int) $me['id']);
        $byClass = [];
        foreach ($mine as $a) {
            $byClass[(int) $a['class_id']]['name'] = $a['class_name'];
            $byClass[(int) $a['class_id']]['count'] = (int) $a['students_count'];
            $byClass[(int) $a['class_id']]['subjects'][] = $a;
        }
        $today = DB::all(
            "SELECT a.period, c.name AS class_name, " . subject_sql('s') . " AS subject_name,
                    SUM(a.status = 'absent') AS absent, SUM(a.status = 'late') AS late
             FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id JOIN classes c ON c.id = e.class_id
             LEFT JOIN subjects s ON s.id = a.subject_id
             WHERE a.school_id = ? AND a.date = ? AND a.recorded_by = ?
             GROUP BY a.period, c.name, s.id, s.name_ar, s.name_fr ORDER BY a.period",
            [sid(), today(), \App\Core\Auth::id()]
        );
        $locks = [];
        foreach (Result::terms() as $t => $label) {
            $locks[$t] = Teacher::lockDate($t);
        }
        $this->view('teacher/home', ['pageTitle' => __('espace_enseignant'), 'me' => $me, 'byClass' => $byClass, 'today' => $today, 'locks' => $locks]);
    }

    // ---------------- غياب الحصة ----------------

    /** حصص الأستاذ: الإعدادي والثانوي بالحصة، والأساسي بالفترة */
    private static function periods(array $class): array
    {
        return array_values(array_filter(AttendanceController::periodsFor($class),
            static fn($p) => Curriculum::isPrimary($class['level_code']) || $p !== 'day'));
    }

    public function attendance(): void
    {
        $me = $this->me();
        $mine = Teacher::assignments((int) $me['id']);
        $src = $_GET;
        // بلا اختيار صريح: الحصة الجارية (أو آخر حصة بدأت اليوم) من جدول الحصص
        $now = null;
        if (empty($src['a']) && empty($src['class_id']) && empty($src['period'])
            && ($this->queryDate('date') ?? today()) === today()
            && ($now = \App\Models\Timetable::currentFor((int) $me['id']))) {
            $src['class_id'] = $now['class_id'];
            $src['subject_id'] = $now['subject_id'];
        }
        [$assign, $class, $subject] = $this->pick($mine, $src);
        $date = $this->queryDate('date') ?? today();
        if ($date > today()) {
            $date = today();
        }
        $periods = $class ? self::periods($class) : [];
        $period = in_array($this->query('period'), $periods, true) ? $this->query('period') : ($periods[0] ?? '');
        if ($now && $class && (int) $class['id'] === $now['class_id']) {
            $guess = Curriculum::isPrimary($class['level_code']) ? ($now['start'] < '12:00' ? 'am' : 'pm') : 's' . $now['num'];
            $period = in_array($guess, $periods, true) ? $guess : $period;
        } else {
            $now = null;
        }
        $students = [];
        $existing = [];
        $absentees = [];
        if ($class) {
            foreach (DB::all(
                'SELECT e.student_id, a.status, a.subject_id FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id
                 WHERE a.school_id = ? AND a.date = ? AND a.period = ? AND e.class_id = ?',
                [sid(), $date, $period, (int) $class['id']]
            ) as $r) {
                $existing[(int) $r['student_id']] = $r['status'];
            }
            $tpl = (string) setting('wa_absence', '');
            foreach (Student::byClass((int) $class['id']) as $s) {
                // لا تصل بيانات الولي إلى الصفحة إلا لتلميذ غائب في هذه الحصة
                $students[] = ['id' => (int) $s['id'], 'full_name' => $s['full_name']];
                $st = $existing[(int) $s['id']] ?? 'present';
                if ($st === 'absent' || $st === 'late') {
                    $g = primary_guardian($s);
                    $absentees[] = ['name' => $s['full_name'], 'status' => $st, 'wa' => wa_link($g['phone'], fill_template($tpl, [
                        'guardian' => $g['name'], 'student' => $s['full_name'], 'class' => $class['name'],
                        'date' => weekday_ar($date) . ' ' . $date . ' — ' . period_name($period) . ' (' . subject_name($subject) . ')' . ($st === 'late' ? __('retard') : ''),
                        'school' => school_name(),
                    ]))];
                }
            }
        }
        $this->view('teacher/attendance', [
            'pageTitle' => __('absences_de_la_seance'), 'mine' => $mine, 'class' => $class, 'subject' => $subject, 'students' => $students,
            'existing' => $existing, 'absentees' => $absentees, 'date' => $date, 'period' => $period, 'periods' => $periods,
            'saved' => $class && $existing !== [], 'ttNow' => $now,
        ]);
    }

    public function saveAttendance(): void
    {
        $me = $this->me();
        [, $class, $subject] = $this->pick(Teacher::assignments((int) $me['id']), $_POST);
        if (!$class) {
            $this->deny();
        }
        [$d, $err] = Validator::make($_POST, [
            'date'   => 'required|date',
            'period' => 'required|in:' . implode(',', self::periods($class)),
        ]);
        if (!$err && ($d['date'] > today() || $d['date'] < date('Y-m-d', strtotime('-7 days')))) {
            $err['date'] = __('l_enseignant_ne_saisit_les_absences');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/teacher/attendance', ['class_id' => $class['id'], 'subject_id' => $subject['id']]);
        }
        $statuses = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
        // الأستاذ يسجل الحضور والغياب والتأخر فقط؛ «مبرر» تضعه الإدارة ويبقى كما هو
        $excused = array_map('intval', array_column(DB::all(
            "SELECT e.student_id FROM attendance_students a JOIN enrollments e ON e.id = a.enrollment_id
             WHERE a.school_id = ? AND a.date = ? AND a.period = ? AND e.class_id = ? AND a.status = 'excused'",
            [sid(), $d['date'], $d['period'], (int) $class['id']]
        ), 'student_id'));
        foreach ($excused as $stId) {
            $statuses[$stId] = 'excused';
        }
        $statuses = array_map(static fn($v) => in_array($v, ['absent', 'late', 'excused'], true) ? $v : 'present', $statuses);
        foreach ($statuses as $stId => $v) {
            if ($v === 'excused' && !in_array((int) $stId, $excused, true)) {
                $statuses[$stId] = 'absent';
            }
        }
        $counts = AttendanceController::storeRoll($class, $d['date'], $d['period'], (int) $subject['id'], $statuses, []);
        Audit::log('update', 'attendance', (int) $class['id'], ['date' => $d['date'], 'period' => $d['period'], 'subject' => (int) $subject['id'],
            'absent' => $counts['absent'], 'late' => $counts['late']]);
        $this->flash('success', sprintf(__('seance_enregistree_d_absent_s_et'), $counts['absent'], $counts['late'], $counts['total']));
        $this->redirect('/teacher/attendance', ['class_id' => $class['id'], 'subject_id' => $subject['id'], 'date' => $d['date'], 'period' => $d['period']]);
    }

    // ---------------- الدرجات ----------------

    public function grades(): void
    {
        $me = $this->me();
        $mine = Teacher::assignments((int) $me['id']);
        [$assign, $class, $subject] = $this->pick($mine, $_GET);
        $term = Result::term($this->query('term')) ?? 1;
        $plan = [];
        if ($class) {
            $ids = array_map('intval', array_column(array_filter($mine, static fn($a) => (int) $a['class_id'] === (int) $class['id']), 'subject_id'));
            $plan = array_values(array_filter(Curriculum::planForClass($class), static fn($s) => in_array((int) $s['id'], $ids, true)));
        }
        $students = $class ? Student::byClass((int) $class['id']) : [];
        // لا نمرر للعرض إلا الاسم ومعرّف التسجيل
        $students = array_map(static fn($s) => ['id' => (int) $s['id'], 'full_name' => $s['full_name'], 'enrollment_id' => (int) $s['enrollment_id']], $students);
        $this->view('results/entry', [
            'pageTitle' => __('mes_notes'), 'classes' => [], 'mine' => $mine, 'assign' => $assign, 'class' => $class, 'plan' => $plan, 'subject' => $subject,
            'students' => $students, 'existing' => $subject ? ResultController::existing($students, (int) $subject['id'], $term) : [],
            'term' => $term, 'evals' => Curriculum::evaluations($class['level_code'] ?? null), 'terms' => Result::terms(),
            'max' => $subject ? (Curriculum::isPrimary($class['level_code']) ? (float) $subject['max_score'] : 20.0) : 20.0,
            'action' => '/teacher/grades', 'teacher' => true,
            'locked' => $assign ? Teacher::locked($assign, $term) : false, 'lockInfo' => $assign ? Teacher::lockInfo($assign, $term) : '',
        ]);
    }

    public function saveGrades(): void
    {
        $me = $this->me();
        $mine = Teacher::assignments((int) $me['id']);
        [$assign, $class, $subject] = $this->pick($mine, $_POST);
        $term = Result::term($_POST['term'] ?? null);
        if (!$class || $term === null) {
            $this->deny();
        }
        $back = ['class_id' => $class['id'], 'subject_id' => $subject['id'], 'term' => $term];
        if (Teacher::locked($assign, $term)) {
            Audit::log('denied', 'result', (int) $subject['id'], ['reason' => 'grade_lock', 'class_id' => $class['id'], 'term' => $term]);
            $this->flash('danger', __('les_notes_de_ce_trimestre_sont') . date_ar((string) Teacher::lockDate($term)) . __('rien_n_a_ete_enregistre_demandez'));
            $this->redirect('/teacher/grades', $back);
        }
        $r = ResultController::storeGrid($class, $subject, $term, $_POST);
        if ($r === null) {
            $this->flash('danger', __('donnees_invalides'));
            $this->redirect('/teacher/grades', $back);
        }
        [$saved, $bad, $max] = $r;
        $this->flash($bad ? 'warning' : 'success', $bad
            ? __('msg.grades_saved_bad', ['saved' => $saved, 'bad' => $bad, 'max' => num($max, 0)])
            : __('msg.grades_saved', ['saved' => $saved, 'subject' => subject_name($subject)]));
        // «حفظ والتالية»: الإسناد التالي (قسم/مادة) للأستاذ
        if (!empty($_POST['next'])) {
            foreach ($mine as $i => $a) {
                if ((int) $a['id'] === (int) $assign['id'] && isset($mine[$i + 1])) {
                    $back['class_id'] = (int) $mine[$i + 1]['class_id'];
                    $back['subject_id'] = (int) $mine[$i + 1]['subject_id'];
                }
            }
        }
        $this->redirect('/teacher/grades', $back);
    }
}
