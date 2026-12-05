<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\DocLang;
use App\Core\Lang;
use App\Core\View;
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
        $data = ['pageTitle' => __('resultats'), 'classes' => $classes, 'class' => $class, 'term' => $term, 'sheet' => $sheet, 'terms' => Result::terms()];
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
        $data = ['pageTitle' => __('resultats_annuels'), 'classes' => $classes, 'class' => $class,
            'annual' => $class ? Result::annual($class) : null];
        if ($this->query('print') === '1' && $class) {
            $this->view('results/annual_print', $data, 'print');
            return;
        }
        $this->view('results/annual', $data);
    }

    /** إدخال درجات مادة واحدة لكل تلاميذ القسم */
    /** شاشة «مادة كاملة»: كل التقييمات (فرضان وامتحان) لكل تلاميذ القسم في جدول واحد */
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
        $students = $class ? Student::byClass((int) $class['id']) : [];
        $this->view('results/entry', [
            'pageTitle' => __('saisie_des_notes'), 'classes' => $classes, 'class' => $class, 'plan' => $plan, 'subject' => $subject,
            'students' => $students, 'existing' => $subject ? self::existing($students, (int) $subject['id'], $term) : [],
            'term' => $term, 'evals' => $evals, 'terms' => Result::terms(), 'max' => $this->maxFor($class, $subject),
            'action' => '/results/entry', 'locked' => false,
        ]);
    }

    /** الدرجات الحالية: [enrollment_id][exam_type] => ['score','note'] */
    public static function existing(array $students, int $subjectId, int $term): array
    {
        $out = [];
        $ids = array_map(static fn($st) => (int) $st['enrollment_id'], $students);
        if (!$ids) {
            return [];
        }
        foreach (DB::all(
            'SELECT enrollment_id, exam_type, score, note FROM results WHERE enrollment_id IN (' . DB::placeholders($ids) . ') AND subject_id = ? AND term = ? AND school_id = ?',
            [...$ids, $subjectId, $term, sid()]
        ) as $r) {
            $out[(int) $r['enrollment_id']][$r['exam_type']] = $r;
        }
        return $out;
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
        $subject = null;
        foreach ($class ? Curriculum::planForClass($class) : [] as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$class || !$subject || $term === null) {
            $this->flash('danger', __('donnees_invalides'));
            $this->redirect('/results/entry');
        }
        $r = self::storeGrid($class, $subject, $term, $_POST);
        if ($r === null) {
            $this->flash('danger', __('donnees_invalides'));
            $this->redirect('/results/entry');
        }
        $this->flashSaved($r, $subject);
        $this->redirect('/results/entry', $this->nextQuery($class, $subjectId, $term));
    }

    /** رسالة نتيجة الحفظ */
    protected function flashSaved(array $r, array $subject): void
    {
        [$saved, $bad, $max] = $r;
        $this->flash($bad ? 'warning' : 'success', $bad
            ? __('msg.grades_saved_bad', ['saved' => $saved, 'bad' => $bad, 'max' => num($max, 0)])
            : __('msg.grades_saved', ['saved' => $saved, 'subject' => subject_name($subject)]));
    }

    /** معاملات العودة إلى الشاشة (أو المادة التالية عند «حفظ والتالية») */
    protected function nextQuery(array $class, int $subjectId, int $term, ?array $allowed = null): array
    {
        $q = ['class_id' => $class['id'], 'subject_id' => $subjectId, 'term' => $term];
        if (!empty($_POST['next'])) {
            $ids = $allowed ?? array_map('intval', array_column(Curriculum::planForClass($class), 'id'));
            $pos = array_search($subjectId, $ids, true);
            if ($pos !== false && isset($ids[$pos + 1])) {
                $q['subject_id'] = $ids[$pos + 1];
            }
        }
        return $q;
    }

    /**
     * حفظ جدول مادة كاملة. الصيغة: score[تقييم][تسجيل]، note[تسجيل] (ملاحظة الامتحان).
     * الصيغة القديمة (eval + score[تسجيل]) ما زالت مقبولة.
     * @return array{0:int,1:int,2:float}|null [المحفوظ، غير الصالح، الدرجة القصوى]
     */
    public static function storeGrid(array $class, array $subject, int $term, array $post): ?array
    {
        $evals = Curriculum::evaluations($class['level_code']);
        $scores = is_array($post['score'] ?? null) ? $post['score'] : [];
        $notes = is_array($post['note'] ?? null) ? $post['note'] : [];
        if (isset($post['eval'])) {
            if (!in_array($post['eval'], $evals, true)) {
                return null;
            }
            $scores = [$post['eval'] => $scores];
            $notes = [$post['eval'] => $notes];
        } else {
            $notes = [end($evals) => $notes];
        }
        $max = Curriculum::isPrimary($class['level_code']) ? (float) $subject['max_score'] : 20.0;
        // المفاتيح = معرّفات التسجيل في هذا القسم فقط
        $valid = array_map('intval', array_column(Student::byClass((int) $class['id']), 'enrollment_id'));
        $subjectId = (int) $subject['id'];
        $bad = 0;
        $saved = 0;
        DB::transaction(function () use ($valid, $scores, $notes, $evals, $max, $subjectId, $term, &$bad, &$saved) {
            foreach ($evals as $eval) {
                if (!is_array($scores[$eval] ?? null)) {
                    continue; // تقييم غير مُرسل: لا نلمسه
                }
                foreach ($valid as $enrId) {
                    if (!array_key_exists($enrId, $scores[$eval]) && !array_key_exists((string) $enrId, $scores[$eval])) {
                        continue;
                    }
                    $v = $scores[$eval][$enrId];
                    $raw = is_string($v) ? str_replace(',', '.', trim($v)) : '';
                    $n = $notes[$eval][$enrId] ?? null;
                    $note = is_string($n) ? mb_substr(trim($n), 0, 255) : null;
                    $r = self::saveScore($enrId, $subjectId, $term, $eval, $raw, $note, $max);
                    if ($r === false) {
                        $bad++;
                    } elseif ($r === true) {
                        $saved++;
                    }
                }
            }
        });
        Audit::log('update', 'result', $subjectId, ['class_id' => $class['id'], 'term' => $term, 'saved' => $saved]);
        return [$saved, $bad, $max];
    }

    /**
     * حفظ نقطة واحدة مع سجل التعديل. النص الفارغ يحذف النقطة. ملاحظة null = تبقى كما هي.
     * @return bool|null true = حُفظت، false = غير صالحة، null = لا شيء (فارغة)
     */
    public static function saveScore(int $enrId, int $subjectId, int $term, string $eval, string $raw, ?string $note, float $max): ?bool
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
        $row = ['score' => round((float) $raw, 2), 'updated_by' => \App\Core\Auth::id()];
        if ($note !== null || !$existing) {
            $row['note'] = $note ?: null;
        }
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
            'pageTitle' => __('historique_des_modifications_de_notes'), 'classes' => $classes, 'classId' => $classId, 'pg' => $pg,
            'student' => $studentId ? Student::find($studentId) : null,
            'rows' => DB::all("SELECT g.*, e.student_id, s.full_name, c.name AS class_name, " . subject_sql('sub') . " AS subject_name, u.full_name AS user_name, u.username
                               $from WHERE $where ORDER BY g.id DESC LIMIT ? OFFSET ?", [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /** كشف الدرجات (بطاقة التلميذ) */
    public function transcript(int $id): void
    {
        $student = Student::find($id) ?? $this->notFound(__('eleve_introuvable'));
        // كشف سنة سابقة: ?year_id=… (التسجيل في تلك السنة)، وإلا التسجيل المرجعي
        $yearId = $this->queryInt('year_id', (int) ($student['school_year_id'] ?? 0));
        $enr = Student::enrollment($id, $yearId) ?? $this->notFound(__('l_eleve_n_est_pas_inscrit'));
        $class = ClassRoom::find((int) $enr['class_id']) ?? $this->notFound();
        $term = Result::term($this->query('term')) ?? 1;
        $sheets = self::sheets($class);
        $D = self::docLang($sheets[$term]['primary']);
        $data = self::transcriptData($student, (int) $enr['id'], $class, $term, $sheets) + ['D' => $D, 'langOverride' => self::langOverride()];
        $this->view($sheets[$term]['primary'] ? 'results/transcript' : 'results/bulletin', $data, 'print');
    }

    /** ?lang=ar|fr|bi لطبعة واحدة */
    private static function langOverride(): ?string
    {
        $l = $_GET['lang'] ?? null;
        return is_string($l) && isset(DocLang::MODES[$l]) ? $l : null;
    }

    /** لغة الكشف (إعداد المرحلة أو ?lang)، وتصبح لغة الأرقام والصفحة أثناء الطباعة */
    private static function docLang(bool $primary): DocLang
    {
        $D = DocLang::forStage($primary, self::langOverride());
        Lang::set($D->locale());
        return $D;
    }

    /** كشوف القسم للفصول الثلاثة (تُحسب مرة واحدة) */
    private static function sheets(array $class): array
    {
        $out = [];
        foreach (array_keys(Result::terms()) as $t) {
            $out[$t] = Result::classSheet($class, $t);
        }
        return $out;
    }

    /** بيانات كشف تلميذ واحد من كشوف قسمه */
    private static function transcriptData(array $student, int $enrollmentId, array $class, int $term, array $sheets): array
    {
        $id = (int) $student['id'];
        $termData = [];
        foreach ($sheets as $t => $sheet) {
            foreach ($sheet['rows'] as $row) {
                if ((int) $row['student']['id'] === $id) {
                    $termData[$t] = $row + ['count' => count(array_filter($sheet['rows'], static fn($r) => $r['avg'] !== null && !$r['incomplete']))];
                }
            }
        }
        $current = $sheets[$term];
        // نفس قاعدة النتائج السنوية: لا معدل عام ولا قرار قبل اكتمال الفصول الثلاثة
        $general = Result::annualAverage(Result::completeOnly(
            array_map(static fn($r) => $r['avg'], $termData),
            array_map(static fn($r) => $r['incomplete'], $termData)
        ));
        // غيابات تلك السنة الدراسية فقط (الغياب مرتبط بالتسجيل السنوي)
        $absences = (int) DB::value(
            "SELECT COUNT(*) FROM attendance_students WHERE enrollment_id = ? AND school_id = ? AND status <> 'late'",
            [$enrollmentId, sid()]
        );
        $year = \App\Models\SchoolYear::find((int) $class['school_year_id']);
        return [
            'pageTitle' => __('bulletin_de_notes') . $student['full_name'], 'student' => $student, 'class' => $class, 'term' => $term,
            'sheet' => $current, 'termData' => $termData, 'mine' => $termData[$term] ?? null, 'general' => $general,
            'absences' => $absences, 'yearName' => $year['name'] ?? '',
            'showAnnual' => $term === 3, 'pass' => $current['pass'],
            'decision' => Result::decision($general, (float) $current['pass']),
        ];
    }

    /** كل كشوف القسم دفعة واحدة للطباعة (صفحة لكل تلميذ) */
    public function classTranscripts(): void
    {
        $class = ClassRoom::find($this->queryInt('class_id')) ?? $this->notFound(__('classe_introuvable'));
        $term = Result::term($this->query('term')) ?? 1;
        @set_time_limit(60);
        $sheets = self::sheets($class);
        $view = $sheets[$term]['primary'] ? 'results/transcript' : 'results/bulletin';
        $D = self::docLang($sheets[$term]['primary']);   // كل كشوف القسم بلغة واحدة
        $pages = [];
        foreach ($sheets[$term]['rows'] as $row) {
            $st = $row['student'];
            $student = Student::find((int) $st['id']);
            if ($student) {
                $pages[] = View::capture($view, self::transcriptData($student, (int) $st['enrollment_id'], $class, $term, $sheets) + ['bulk' => true, 'D' => $D]);
            }
        }
        $this->view('results/transcripts_class', [
            'pageTitle' => __('bulletins') . $class['name'] . __('trimestre') . term_label($term), 'class' => $class, 'term' => $term,
            'pages' => $pages, 'D' => $D, 'langOverride' => self::langOverride(), 'backUrl' => url('/results', ['class_id' => $class['id'], 'term' => $term]),
        ], 'print');
    }
}
