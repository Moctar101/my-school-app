<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Models\ClassRoom;
use App\Models\Curriculum;
use App\Models\Result;
use App\Models\Student;

final class ResultController extends Controller
{
    private function pick(): array
    {
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id', (int) ($classes[0]['id'] ?? 0));
        $class = $classId ? ClassRoom::find($classId) : null;
        $term = Result::term($this->query('term')) ?? 1;
        return [$classes, $class, $term];
    }

    /** كشف القسم لفصل: كل التلاميذ × كل المواد مع المعدل والرتبة */
    public function index(): void
    {
        [$classes, $class, $term] = $this->pick();
        $sheet = $class ? Result::classSheet($class, $term) : null;
        $data = ['pageTitle' => 'النتائج', 'classes' => $classes, 'class' => $class, 'term' => $term, 'sheet' => $sheet, 'terms' => Result::TERMS];
        if ($this->query('print') === '1' && $class) {
            $this->view('results/sheet_print', $data, 'print');
            return;
        }
        $this->view('results/index', $data);
    }

    /** النتائج السنوية والقرار (ينتقل / يعيد) */
    public function annual(): void
    {
        [$classes, $class] = $this->pick();
        $data = ['pageTitle' => 'النتائج السنوية', 'classes' => $classes, 'class' => $class,
            'annual' => $class ? Result::annual($class) : null];
        if ($this->query('print') === '1' && $class) {
            $this->view('results/annual_print', $data, 'print');
            return;
        }
        $this->view('results/annual', $data);
    }

    /** إدخال درجات مادة واحدة لكل تلاميذ القسم */
    public function entry(): void
    {
        [$classes, $class, $term] = $this->pick();
        $plan = $class ? Curriculum::planForClass($class) : [];
        $subjectId = $this->queryInt('subject_id', (int) ($plan[0]['id'] ?? 0));
        $subject = null;
        foreach ($plan as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        $evals = Curriculum::evaluations($class['level_code'] ?? null);
        $eval = in_array($this->query('eval'), $evals, true) ? $this->query('eval') : end($evals);
        $students = $class ? Student::byClass((int) $class['id']) : [];
        $existing = [];
        if ($class && $subject && $students) {
            $ids = array_map(static fn($st) => (int) $st['enrollment_id'], $students);
            foreach (DB::all(
                'SELECT enrollment_id, score, note FROM results WHERE enrollment_id IN (' . DB::placeholders($ids) . ') AND subject_id = ? AND term = ? AND exam_type = ?
                 AND school_id = ?',
                [...$ids, $subjectId, $term, $eval, sid()]
            ) as $r) {
                $existing[(int) $r['enrollment_id']] = $r;
            }
        }
        $this->view('results/entry', [
            'pageTitle' => 'إدخال الدرجات', 'classes' => $classes, 'class' => $class, 'plan' => $plan, 'subject' => $subject,
            'students' => $students, 'existing' => $existing, 'term' => $term, 'eval' => $eval, 'evals' => $evals,
            'terms' => Result::TERMS, 'max' => $this->maxFor($class, $subject),
        ]);
    }

    private function maxFor(?array $class, ?array $subject): float
    {
        if (!$subject) {
            return 20;
        }
        return Curriculum::isPrimary($class['level_code'] ?? null) ? (float) $subject['max_score'] : 20.0;
    }

    public function saveEntry(): void
    {
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0));
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $term = Result::term($_POST['term'] ?? null);
        $eval = (string) ($_POST['eval'] ?? '');
        $subject = null;
        foreach ($class ? Curriculum::planForClass($class) : [] as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$class || !$subject || $term === null || !in_array($eval, Curriculum::evaluations($class['level_code']), true)) {
            $this->flash('danger', 'بيانات غير صالحة.');
            $this->redirect('/results/entry');
        }
        $max = $this->maxFor($class, $subject);
        // المفاتيح في النموذج = معرّفات التسجيل في هذا القسم فقط
        $valid = array_map('intval', array_column(Student::byClass((int) $class['id']), 'enrollment_id'));
        $scores = is_array($_POST['score'] ?? null) ? $_POST['score'] : [];
        $notes = is_array($_POST['note'] ?? null) ? $_POST['note'] : [];
        $bad = 0;
        $saved = 0;

        DB::transaction(function () use ($valid, $scores, $notes, $max, $subjectId, $term, $eval, &$bad, &$saved) {
            foreach ($valid as $enrId) {
                $raw = is_string($scores[$enrId] ?? null) ? str_replace(',', '.', trim($scores[$enrId])) : '';
                $note = is_string($notes[$enrId] ?? null) ? mb_substr(trim($notes[$enrId]), 0, 255) : '';
                $r = self::saveScore($enrId, $subjectId, $term, $eval, $raw, $note, $max);
                if ($r === false) {
                    $bad++;
                } elseif ($r === true) {
                    $saved++;
                }
            }
        });
        Audit::log('update', 'result', $subjectId, ['class_id' => $class['id'], 'term' => $term, 'eval' => $eval, 'saved' => $saved]);
        $this->flash($bad ? 'warning' : 'success', $bad
            ? "تم حفظ {$saved} درجة. {$bad} درجة غير صالحة (يجب أن تكون بين 0 و " . num($max, 0) . ') ولم تُحفظ.'
            : "تم حفظ {$saved} درجة لمادة «{$subject['name_ar']}» — " . Curriculum::evalLabel($eval) . '.');
        $q = ['class_id' => $class['id'], 'subject_id' => $subjectId, 'term' => $term, 'eval' => $eval];
        if (!empty($_POST['next'])) {
            $ids = array_map('intval', array_column(Curriculum::planForClass($class), 'id'));
            $pos = array_search($subjectId, $ids, true);
            if ($pos !== false && isset($ids[$pos + 1])) {
                $q['subject_id'] = $ids[$pos + 1];
            }
        }
        $this->redirect('/results/entry', $q);
    }

    /**
     * حفظ نقطة واحدة مع سجل التعديل. النص الفارغ يحذف النقطة.
     * @return bool|null true = حُفظت، false = غير صالحة، null = لا شيء (فارغة)
     */
    public static function saveScore(int $enrId, int $subjectId, int $term, string $eval, string $raw, string $note, float $max): ?bool
    {
        $existing = DB::one(
            'SELECT id, score FROM results WHERE enrollment_id = ? AND subject_id = ? AND term = ? AND exam_type = ? AND school_id = ?',
            [$enrId, $subjectId, $term, $eval, sid()]
        );
        $old = $existing ? round((float) $existing['score'], 2) : null;
        if ($raw === '') {
            if ($existing) {
                DB::delete('results', (int) $existing['id']);
                self::logChange($enrId, $subjectId, $term, $eval, $old, null);
            }
            return null;
        }
        if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > $max) {
            return false;
        }
        $row = ['score' => round((float) $raw, 2), 'note' => $note ?: null, 'updated_by' => \App\Core\Auth::id()];
        if ($old === null || abs($old - $row['score']) > 0.001) {
            self::logChange($enrId, $subjectId, $term, $eval, $old, $row['score']);
        }
        if ($existing) {
            DB::update('results', $row, (int) $existing['id']);
        } else {
            DB::insert('results', $row + ['enrollment_id' => $enrId, 'subject_id' => $subjectId, 'term' => $term, 'exam_type' => $eval]);
        }
        return true;
    }

    /** سطر في سجل تعديل النقاط: (التلميذ، المادة، التقييم، القديم ← الجديد، المستخدم، الوقت) */
    private static function logChange(int $enrId, int $subjectId, int $term, string $eval, ?float $old, ?float $new): void
    {
        DB::insert('grade_log', [
            'enrollment_id' => $enrId, 'subject_id' => $subjectId, 'term' => $term,
            'exam_type' => $eval, 'old_score' => $old, 'new_score' => $new, 'user_id' => \App\Core\Auth::id(),
            'ip' => client_ip(), 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** سجل تعديل النقاط (للمدير): تصفية بالقسم أو التلميذ */
    public function log(): void
    {
        $classes = ClassRoom::forYear();
        $classId = $this->queryInt('class_id');
        $studentId = $this->queryInt('student_id');
        $w = ['g.school_id = ?'];
        $p = [sid()];
        if ($studentId) {
            $w[] = 'e.student_id = ?';
            $p[] = $studentId;
        } elseif ($classId) {
            $w[] = 'e.class_id = ?';
            $p[] = $classId;
        }
        $where = implode(' AND ', $w);
        $from = 'FROM grade_log g JOIN enrollments e ON e.id = g.enrollment_id JOIN students s ON s.id = e.student_id
                 JOIN classes c ON c.id = e.class_id LEFT JOIN subjects sub ON sub.id = g.subject_id LEFT JOIN users u ON u.id = g.user_id';
        $pg = new \App\Core\Paginator((int) DB::value("SELECT COUNT(*) $from WHERE $where", $p), 50);
        $this->view('results/log', [
            'pageTitle' => 'سجل تعديل النقاط', 'classes' => $classes, 'classId' => $classId, 'pg' => $pg,
            'student' => $studentId ? Student::find($studentId) : null,
            'rows' => DB::all("SELECT g.*, e.student_id, s.full_name, c.name AS class_name, sub.name_ar AS subject_name, u.full_name AS user_name, u.username
                               $from WHERE $where ORDER BY g.id DESC LIMIT ? OFFSET ?", [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /** كشف الدرجات (بطاقة التلميذ) */
    public function transcript(int $id): void
    {
        $student = Student::find($id) ?? $this->notFound('التلميذ غير موجود.');
        // كشف سنة سابقة: ?year_id=… (التسجيل في تلك السنة)، وإلا التسجيل المرجعي
        $yearId = $this->queryInt('year_id', (int) ($student['school_year_id'] ?? 0));
        $enr = Student::enrollment($id, $yearId) ?? $this->notFound('التلميذ غير مسجل في تلك السنة.');
        $class = ClassRoom::find((int) $enr['class_id']) ?? $this->notFound();
        $year = \App\Models\SchoolYear::find($yearId);
        $term = Result::term($this->query('term')) ?? 1;
        $termData = [];
        $current = null;
        foreach (array_keys(Result::TERMS) as $t) {
            $sheet = Result::classSheet($class, $t);
            foreach ($sheet['rows'] as $row) {
                if ((int) $row['student']['id'] === $id) {
                    $termData[$t] = $row + ['count' => count(array_filter($sheet['rows'], static fn($r) => $r['avg'] !== null && !$r['incomplete']))];
                }
            }
            if ($t === $term) {
                $current = $sheet;
            }
        }
        // نفس قاعدة النتائج السنوية: لا معدل عام ولا قرار قبل اكتمال الفصول الثلاثة
        $general = Result::annualAverage(Result::completeOnly(
            array_map(static fn($r) => $r['avg'], $termData),
            array_map(static fn($r) => $r['incomplete'], $termData)
        ));
        // غيابات تلك السنة الدراسية فقط (الغياب مرتبط بالتسجيل السنوي)
        $absences = (int) DB::value(
            "SELECT COUNT(*) FROM attendance_students WHERE enrollment_id = ? AND school_id = ? AND status <> 'late'",
            [(int) $enr['id'], sid()]
        );
        $this->view($current['primary'] ? 'results/transcript' : 'results/bulletin', [
            'pageTitle' => 'كشف درجات ' . $student['full_name'], 'student' => $student, 'class' => $class, 'term' => $term,
            'sheet' => $current, 'termData' => $termData, 'mine' => $termData[$term] ?? null, 'general' => $general,
            'absences' => $absences, 'yearName' => $year['name'] ?? '',
            'showAnnual' => $term === 3, 'pass' => $current['pass'],
            'decision' => Result::decision($general, (float) $current['pass']),
        ], 'print');
    }
}
