<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Core\Validator;
use App\Models\ClassRoom;
use App\Models\Curriculum;
use App\Models\Result;
use App\Models\Teacher;

/**
 * المدير: إسناد المواد للأساتذة (قسم × مادة ← أستاذ)، وتواريخ قفل النقاط لكل فصل،
 * والإذن المؤقت لأستاذ بالتعديل بعد القفل (teacher_assignments.unlocked_until).
 */
final class AssignmentController extends Controller
{
    public const UNLOCK_HOURS = [24, 48, 72, 168];

    public function index(): void
    {
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id', (int) ($classes[0]['id'] ?? 0));
        $class = $classId ? ClassRoom::find($classId) : null;
        $current = [];
        if ($class) {
            foreach (DB::all('SELECT * FROM teacher_assignments WHERE school_id = ? AND class_id = ?', [sid(), $classId]) as $a) {
                $current[(int) $a['subject_id']] = $a;
            }
        }
        $locks = [];
        foreach (Result::terms() as $t => $l) {
            $locks[$t] = Teacher::lockDate($t);
        }
        $teachers = Teacher::staff();
        $load = [];
        foreach (DB::all(
            'SELECT ta.employee_id, COUNT(*) AS n, COUNT(DISTINCT ta.class_id) AS classes FROM teacher_assignments ta JOIN classes c ON c.id = ta.class_id
             WHERE ta.school_id = ? AND c.school_year_id = ? GROUP BY ta.employee_id',
            [sid(), \App\Models\SchoolYear::currentId()]
        ) as $r) {
            $load[(int) $r['employee_id']] = $r;
        }
        $this->view('teachers/index', [
            'pageTitle' => __('enseignants_et_affectations'), 'classes' => $classes, 'class' => $class,
            'plan' => $class ? Curriculum::planForClass($class) : [], 'current' => $current, 'teachers' => $teachers,
            'load' => $load, 'locks' => $locks, 'terms' => Result::terms(), 'hours' => self::UNLOCK_HOURS,
        ]);
    }

    /** حفظ إسناد مواد قسم: teacher[subject_id] = employee_id أو فارغ */
    public function save(): void
    {
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0));
        if (!$class) {
            $this->notFound(__('classe_introuvable'));
        }
        $subjects = array_map('intval', array_column(Curriculum::planForClass($class), 'id'));
        $teacherIds = array_map('intval', array_column(Teacher::staff(), 'id'));
        $posted = is_array($_POST['teacher'] ?? null) ? $_POST['teacher'] : [];
        $n = 0;
        DB::transaction(function () use ($class, $subjects, $teacherIds, $posted, &$n) {
            foreach ($subjects as $subId) {
                $emp = (int) ($posted[$subId] ?? 0);
                $row = DB::one('SELECT id, employee_id FROM teacher_assignments WHERE school_id = ? AND class_id = ? AND subject_id = ?', [sid(), (int) $class['id'], $subId]);
                if ($emp && !in_array($emp, $teacherIds, true)) {
                    continue;
                }
                if (!$emp) {
                    if ($row) {
                        DB::run('DELETE FROM teacher_assignments WHERE id = ? AND school_id = ?', [(int) $row['id'], sid()]);
                    }
                    continue;
                }
                if ($row && (int) $row['employee_id'] === $emp) {
                    $n++;
                    continue;
                }
                if ($row) {
                    // أستاذ جديد للمادة: يسقط أي إذن سابق
                    DB::run('UPDATE teacher_assignments SET employee_id = ?, unlocked_until = NULL WHERE id = ? AND school_id = ?', [$emp, (int) $row['id'], sid()]);
                } else {
                    DB::insert('teacher_assignments', ['employee_id' => $emp, 'class_id' => (int) $class['id'], 'subject_id' => $subId]);
                }
                $n++;
            }
        });
        Audit::log('update', 'assignment', (int) $class['id'], ['assigned' => $n]);
        $this->flash('success', __('msg.assign_saved', ['n' => $n, 'class' => $class['name']]));
        $this->redirect('/teachers', ['class_id' => $class['id']]);
    }

    /** تواريخ قفل النقاط: lock[فصل] = تاريخ أو فارغ (لا قفل) */
    public function locks(): void
    {
        $posted = is_array($_POST['lock'] ?? null) ? $_POST['lock'] : [];
        $saved = [];
        foreach (Result::terms() as $t => $l) {
            $v = trim((string) ($posted[$t] ?? ''));
            if ($v !== '' && !Validator::isDate($v)) {
                $this->flash('danger', __('date_invalide_pour_le_trimestre') . $l . '.');
                $this->redirect('/teachers');
            }
            Settings::set('grade_lock_' . $t, $v);
            $saved[$t] = $v;
        }
        Audit::log('update', 'grade_lock', null, $saved);
        $this->flash('success', __('delais_de_verrouillage_des_notes_enregis'));
        $this->redirect('/teachers', ['class_id' => (int) ($_POST['class_id'] ?? 0) ?: null]);
    }

    /** إذن مؤقت بالتعديل بعد القفل (hours) أو سحبه (hours = 0) */
    public function unlock(int $id): void
    {
        $a = DB::one('SELECT * FROM teacher_assignments WHERE id = ? AND school_id = ?', [$id, sid()]) ?? $this->notFound();
        $hours = (int) ($_POST['hours'] ?? 0);
        $until = in_array($hours, self::UNLOCK_HOURS, true) ? date('Y-m-d H:i:s', time() + $hours * 3600) : null;
        DB::run('UPDATE teacher_assignments SET unlocked_until = ? WHERE id = ? AND school_id = ?', [$until, $id, sid()]);
        Audit::log($until ? 'unlock' : 'lock', 'assignment', $id, ['until' => $until]);
        $this->flash('success', $until ? __('l_enseignant_peut_modifier_les_notes') . date_ar($until, true) . '.' : __('autorisation_retiree'));
        $this->redirect('/teachers', ['class_id' => (int) $a['class_id']]);
    }
}
