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
        $term = in_array($this->query('term'), Result::TERMS, true) ? $this->query('term') : Result::TERMS[0];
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
            $ids = array_map(static fn($st) => (int) $st['id'], $students);
            foreach (DB::all(
                'SELECT student_id, score, note FROM Results WHERE student_id IN (' . DB::placeholders($ids) . ') AND subject_id = ? AND term = ? AND exam_type = ?
                 AND academic_year_id = ? AND school_id = ?',
                [...$ids, $subjectId, $term, $eval, (int) $class['school_year_id'], sid()]
            ) as $r) {
                $existing[(int) $r['student_id']] = $r;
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
        $term = (string) ($_POST['term'] ?? '');
        $eval = (string) ($_POST['eval'] ?? '');
        $subject = null;
        foreach ($class ? Curriculum::planForClass($class) : [] as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$class || !$subject || !in_array($term, Result::TERMS, true) || !in_array($eval, Curriculum::evaluations($class['level_code']), true)) {
            $this->flash('danger', 'بيانات غير صالحة.');
            $this->redirect('/results/entry');
        }
        $yearId = (int) $class['school_year_id'];
        $max = $this->maxFor($class, $subject);
        $valid = array_map('intval', array_column(Student::byClass((int) $class['id']), 'id'));
        $scores = is_array($_POST['score'] ?? null) ? $_POST['score'] : [];
        $notes = is_array($_POST['note'] ?? null) ? $_POST['note'] : [];
        $bad = 0;
        $saved = 0;

        DB::transaction(function () use ($valid, $scores, $notes, $max, $class, $subjectId, $term, $eval, $yearId, &$bad, &$saved) {
            foreach ($valid as $stId) {
                $raw = is_string($scores[$stId] ?? null) ? str_replace(',', '.', trim($scores[$stId])) : '';
                $note = is_string($notes[$stId] ?? null) ? mb_substr(trim($notes[$stId]), 0, 255) : '';
                $existing = DB::one(
                    'SELECT id, score FROM Results WHERE student_id = ? AND subject_id = ? AND term = ? AND exam_type = ? AND academic_year_id = ? AND school_id = ?',
                    [$stId, $subjectId, $term, $eval, $yearId, sid()]
                );
                $old = $existing ? round((float) $existing['score'], 2) : null;
                if ($raw === '') {
                    if ($existing) {
                        DB::delete('Results', (int) $existing['id']);
                        self::logChange($stId, $subjectId, $yearId, $term, $eval, $old, null);
                    }
                    continue;
                }
                if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > $max) {
                    $bad++;
                    continue;
                }
                $row = ['score' => round((float) $raw, 2), 'note' => $note ?: null, 'class_id' => (int) $class['id']];
                if ($old === null || abs($old - $row['score']) > 0.001) {
                    self::logChange($stId, $subjectId, $yearId, $term, $eval, $old, $row['score']);
                }
                if ($existing) {
                    DB::update('Results', $row, (int) $existing['id']);
                } else {
                    DB::insert('Results', $row + ['student_id' => $stId, 'subject_id' => $subjectId,
                        'academic_year_id' => $yearId, 'term' => $term, 'exam_type' => $eval]);
                }
                $saved++;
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

    /** سطر في سجل تعديل النقاط: (التلميذ، المادة، التقييم، القديم ← الجديد، المستخدم، الوقت) */
    private static function logChange(int $studentId, int $subjectId, int $yearId, string $term, string $eval, ?float $old, ?float $new): void
    {
        DB::insert('grade_log', [
            'student_id' => $studentId, 'subject_id' => $subjectId, 'academic_year_id' => $yearId, 'term' => $term,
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
            $w[] = 'g.student_id = ?';
            $p[] = $studentId;
        } elseif ($classId) {
            $w[] = 's.class_id = ?';
            $p[] = $classId;
        }
        $where = implode(' AND ', $w);
        $from = 'FROM grade_log g JOIN students s ON s.id = g.student_id AND s.school_id = g.school_id
                 LEFT JOIN subjects sub ON sub.id = g.subject_id LEFT JOIN users u ON u.id = g.user_id';
        $pg = new \App\Core\Paginator((int) DB::value("SELECT COUNT(*) $from WHERE $where", $p), 50);
        $this->view('results/log', [
            'pageTitle' => 'سجل تعديل النقاط', 'classes' => $classes, 'classId' => $classId, 'pg' => $pg,
            'student' => $studentId ? Student::find($studentId) : null,
            'rows' => DB::all("SELECT g.*, s.full_name, sub.name_ar AS subject_name, u.full_name AS user_name, u.username
                               $from WHERE $where ORDER BY g.id DESC LIMIT ? OFFSET ?", [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /** كشف الدرجات (بطاقة التلميذ) */
    public function transcript(int $id): void
    {
        $student = Student::find($id) ?? $this->notFound('التلميذ غير موجود.');
        $class = ClassRoom::find((int) $student['class_id']) ?? $this->notFound();
        $term = in_array($this->query('term'), Result::TERMS, true) ? $this->query('term') : Result::TERMS[0];
        $termData = [];
        $current = null;
        foreach (Result::TERMS as $t) {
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
        // غيابات السنة الدراسية للقسم فقط (كانت تُحسب كل الغيابات منذ التسجيل)
        $year = \App\Models\SchoolYear::find((int) $class['school_year_id']);
        [$yFrom, $yTo] = \App\Models\SchoolYear::range($year);
        $absences = (int) DB::value(
            "SELECT COUNT(*) FROM attendance_students WHERE student_id = ? AND school_id = ? AND status <> 'late' AND date BETWEEN ? AND ?",
            [$id, sid(), $yFrom, $yTo]
        );
        $this->view($current['primary'] ? 'results/transcript' : 'results/bulletin', [
            'pageTitle' => 'كشف درجات ' . $student['full_name'], 'student' => $student, 'class' => $class, 'term' => $term,
            'sheet' => $current, 'termData' => $termData, 'mine' => $termData[$term] ?? null, 'general' => $general,
            'absences' => $absences, 'yearName' => $student['year_name'] ?? '',
            'showAnnual' => $term === 'الثالث', 'pass' => $current['pass'],
            'decision' => Result::decision($general, (float) $current['pass']),
        ], 'print');
    }
}
