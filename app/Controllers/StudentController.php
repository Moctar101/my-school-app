<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\ClassRoom;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;

final class StudentController extends Controller
{
    private function filters(): array
    {
        $status = $this->query('status', 'active');
        return [
            'q'        => mb_substr((string) $this->query('q', ''), 0, 80),
            'class_id' => $this->queryInt('class_id'),
            'year_id'  => SchoolYear::currentId(),
            'status'   => in_array($status, ['active', 'archived'], true) ? $status : 'active',
            'gender'   => in_array($this->query('gender'), ['male', 'female'], true) ? $this->query('gender') : '',
        ];
    }

    public function index(): void
    {
        $f = $this->filters();
        $pg = new Paginator(Student::count($f), 30);
        $this->view('students/index', [
            'pageTitle' => __('eleves'),
            'students'  => Student::search($f, $pg),
            'classes'   => ClassRoom::forYear(),
            'f'         => $f,
            'pg'        => $pg,
        ]);
    }

    public function show(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound(__('eleve_introuvable'));
        $year = $s['school_year_id'] ? SchoolYear::find((int) $s['school_year_id']) : SchoolYear::current();
        $enrId = (int) ($s['enrollment_id'] ?? 0);
        $data = ['pageTitle' => $s['full_name'], 's' => $s, 'months' => SchoolYear::months($year), 'history' => Student::history($id),
            'currentYearId' => SchoolYear::currentId(), 'classes' => ClassRoom::forYear(), 'purge' => Student::canPurge($s)];

        if (can([Auth::ADMIN, Auth::ACCOUNTANT])) {
            [$from, $to] = SchoolYear::range($year);
            $data['paid'] = $enrId ? Payment::paidMap($enrId, $from, $to) : [];
        }
        if (can([Auth::ADMIN, Auth::OBSERVER])) {
            $data['absences'] = DB::all(
                'SELECT a.*, ' . subject_sql('sub') . ' AS subject_name FROM attendance_students a LEFT JOIN subjects sub ON sub.id = a.subject_id
                 WHERE a.enrollment_id = ? AND a.school_id = ? ORDER BY a.date DESC LIMIT 60',
                [$enrId, sid()]
            );
            $rows = DB::all(
                'SELECT r.term, r.exam_type, r.score, sub.name_ar, sub.name_fr, sub.max_score FROM results r
                 JOIN subjects sub ON sub.id = r.subject_id
                 WHERE r.enrollment_id = ? AND r.school_id = ? ORDER BY r.term, sub.display_order',
                [$enrId, sid()]
            );
            $byTerm = [];
            foreach ($rows as $r) {
                $byTerm[(int) $r['term']][] = $r;
            }
            $data['resultsByTerm'] = $byTerm;
        }
        $this->view('students/show', $data);
    }

    public function create(): void
    {
        $this->view('students/form', [
            'pageTitle' => __('ajouter_un_eleve'),
            's'         => ['school_number' => Student::nextSchoolNumber(), 'class_id' => $this->queryInt('class_id'), 'primary_guardian' => 1],
            'classes'   => ClassRoom::forYear(),
        ]);
    }

    public function edit(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        $this->view('students/form', [
            'pageTitle' => __('modifier_l_eleve'),
            's'         => $s,
            // القسم يُغيَّر داخل سنة التسجيل نفسها فقط (الانتقال لسنة أخرى = ترحيل)
            'classes'   => ClassRoom::forYear($s['school_year_id'] ? (int) $s['school_year_id'] : null),
        ]);
    }

    /** @return array{0:array,1:array,2:array} [بيانات التلميذ، بيانات التسجيل، الأخطاء] */
    private function validate(int $exceptId = 0, ?int $yearId = null): array
    {
        $relations = implode(',', array_keys(Student::relations()));
        [$d, $errors] = Validator::make($_POST, [
            'full_name'          => 'required|string|min:3|max:150',
            'gender'             => 'required|in:male,female',
            'birth_date'         => 'nullable|date',
            'national_id'        => 'nullable|digits:10',
            'school_number'      => 'required|digits_between:1,12',
            'class_id'           => 'required|int|min:1',
            'guardian_name'      => 'nullable|string|max:150',
            'guardian_relation'  => 'nullable|in:' . $relations,
            'guardian_phone'     => 'nullable|phone',
            'guardian2_name'     => 'nullable|string|max:150',
            'guardian2_relation' => 'nullable|in:' . $relations,
            'guardian2_phone'    => 'nullable|phone',
            'primary_guardian'   => 'nullable|in:1,2',
        ] + (can([Auth::ADMIN]) ? [
            'monthly_fee'    => 'nullable|numeric|min:0|max:10000000',
            'fee_note'       => 'nullable|string|max:100',
        ] : []));
        $class = null;
        if (!$errors) {
            $class = ClassRoom::find((int) $d['class_id']);
            if (!$class || ($yearId !== null && (int) $class['school_year_id'] !== $yearId)) {
                $errors['class_id'] = __('la_classe_choisie_n_existe_pas');
            }
            if ($d['national_id'] !== null && Student::duplicateField('national_id', (string) $d['national_id'], $exceptId)) {
                $errors['national_id'] = __('ce_nni_est_deja_enregistre_pour');
            }
            if (Student::duplicateField('school_number', (string) $d['school_number'], $exceptId)) {
                $errors['school_number'] = __('ce_matricule_est_deja_utilise_par');
            }
            if ($d['birth_date'] && $d['birth_date'] > today()) {
                $errors['birth_date'] = __('la_date_de_naissance_ne_peut');
            }
            if ((int) ($d['primary_guardian'] ?? 1) === 2 && empty($d['guardian2_phone'])) {
                $errors['primary_guardian'] = __('le_tuteur_principal_pour_whatsapp_doit');
            }
        }
        $d['primary_guardian'] = (int) ($d['primary_guardian'] ?? 1);
        $student = array_intersect_key($d, array_flip(Student::FIELDS));
        $enr = array_intersect_key($d, array_flip(['monthly_fee', 'fee_note']));
        return [$student, $enr + ['class' => $class], $errors];
    }

    public function store(): void
    {
        [$d, $enr, $errors] = $this->validate(0, SchoolYear::currentId());
        [$photo, $photoErr] = Upload::image($_FILES['photo'] ?? [], 'students', 600);
        if ($photoErr) {
            $errors['photo'] = $photoErr;
        }
        if ($errors) {
            Upload::remove('students', $photo);
            $this->keepOld($_POST);
            $this->flash('danger', implode("\n", $errors));
            $this->redirect('/students/create');
        }
        $class = $enr['class'];
        unset($enr['class']);
        $d['photo'] = $photo;
        $d['registration_date'] = today();
        $d['created_by'] = Auth::id();
        $id = DB::transaction(static function () use ($d, $class, $enr) {
            $id = DB::insert('students', $d);
            Student::enroll($id, $class, $enr);
            return $id;
        });
        Audit::log('create', 'student', $id, ['name' => $d['full_name']]);
        $this->clearOld();
        $this->flash('success', __('eleve_ajoute') . $d['full_name'] . '».');
        if (isset($_POST['add_another'])) {
            $this->redirect('/students/create', ['class_id' => $class['id']]);
        }
        $this->redirect('/students/' . $id);
    }

    public function update(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        [$d, $enr, $errors] = $this->validate($id, $s['school_year_id'] ? (int) $s['school_year_id'] : SchoolYear::currentId());
        [$photo, $photoErr] = Upload::image($_FILES['photo'] ?? [], 'students', 600);
        if ($photoErr) {
            $errors['photo'] = $photoErr;
        }
        if ($errors) {
            Upload::remove('students', $photo);
            $this->keepOld($_POST);
            $this->flash('danger', implode("\n", $errors));
            $this->redirect('/students/' . $id . '/edit');
        }
        if ($photo) {
            Upload::remove('students', MediaController::normalize((string) $s['photo']));
            $d['photo'] = $photo;
        } elseif (!empty($_POST['remove_photo'])) {
            Upload::remove('students', MediaController::normalize((string) $s['photo']));
            $d['photo'] = null;
        }
        $class = $enr['class'];
        unset($enr['class']);
        DB::transaction(static function () use ($id, $d, $class, $enr) {
            DB::update('students', $d, $id);
            // نفس السنة: تغيير القسم أو الرسوم يعدّل التسجيل القائم ولا يمس الدرجات أو الدفعات
            Student::enroll($id, $class, $enr);
        });
        Audit::log('update', 'student', $id, ['name' => $d['full_name']]);
        $this->clearOld();
        $this->flash('success', __('modifications_enregistrees'));
        $this->redirect('/students/' . $id);
    }

    /** تسجيل تلميذ (قديم أو مُعاد) في قسم من السنة الحالية */
    public function enroll(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0));
        if (!$class || (int) $class['school_year_id'] !== SchoolYear::currentId()) {
            $this->flash('danger', __('choisissez_une_classe_de_l_annee'));
            $this->redirect('/students/' . $id);
        }
        Student::enroll($id, $class);
        DB::run('UPDATE students SET archived_at = NULL, archive_reason = NULL WHERE id = ? AND school_id = ?', [$id, sid()]);
        Audit::log('update', 'student', $id, ['enrolled' => $class['id']]);
        $this->flash('success', __('inscrit') . $s['full_name'] . __('en') . $class['name'] . '».');
        $this->redirect('/students/' . $id);
    }

    /** أرشفة (غادر المدرسة): يختفي من القوائم ويبقى كل تاريخه */
    public function archive(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 100);
        DB::update('students', ['archived_at' => date('Y-m-d H:i:s'), 'archive_reason' => $reason ?: null], $id);
        Audit::log('archive', 'student', $id, ['name' => $s['full_name'], 'reason' => $reason]);
        $this->flash('success', __('archive') . $s['full_name'] . __('vous_pouvez_le_restaurer_depuis_eleves'));
        $this->redirect('/students/' . $id);
    }

    public function restore(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        DB::update('students', ['archived_at' => null, 'archive_reason' => null], $id);
        Audit::log('restore', 'student', $id, ['name' => $s['full_name']]);
        $this->flash('success', __('restaure') . $s['full_name'] . '».' . ((int) ($s['school_year_id'] ?? 0) !== SchoolYear::currentId()
            ? __('inscrivez_le_dans_une_classe_de') : ''));
        $this->redirect('/students/' . $id);
    }

    /** حذف نهائي: للمدير، بعد مدة الأرشفة، ولمن لا دفعات له (القاعدة تمنع الباقي أيضاً) */
    public function destroy(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        [$ok, $why] = Student::canPurge($s);
        if (!$ok) {
            $this->flash('warning', __('suppression_definitive_impossible') . $why);
            $this->redirect('/students/' . $id);
        }
        try {
            // التسجيلات والدرجات والغياب تُحذف تلقائياً (ON DELETE CASCADE)؛ الدفعات تمنع الحذف (RESTRICT)
            DB::delete('students', $id);
        } catch (\PDOException $e) {
            $this->flash('warning', __('suppression_definitive_impossible_l_elev'));
            $this->redirect('/students/' . $id);
        }
        Upload::remove('students', MediaController::normalize((string) $s['photo']));
        Audit::log('delete', 'student', $id, ['name' => $s['full_name']]);
        $this->flash('success', __('eleve_supprime_definitivement'));
        $this->redirect('/students', ['status' => 'archived']);
    }

    public function export(): void
    {
        $f = $this->filters();
        Audit::log('export', 'student', null, ['class_id' => $f['class_id']]);
        $rows = array_map(static fn($s) => [
            $s['school_number'], $s['full_name'], gender_label($s['gender']), $s['birth_date'], $s['national_id'],
            $s['class_name'], $s['guardian_name'], $s['guardian_phone'], $s['guardian2_name'], $s['guardian2_phone'],
            $s['archived_at'] ? __('archive_2') : __('inscrit_2'),
            $s['monthly_fee'] === null ? '' : ((float) $s['monthly_fee'] > 0 ? $s['monthly_fee'] : __('exonere')), $s['fee_note'],
        ], Student::search($f));
        Csv::download('students', [__('matricule'), __('nom'), __('sexe'), __('date_de_naissance'), __('nni'), __('classe'), __('parent_tuteur'), __('telephone_du_parent'),
            __('second_tuteur'), __('telephone_du_second_tuteur'), __('statut'), __('frais_particuliers'), __('motif_de_la_reduction')], $rows);
    }

    public function printList(): void
    {
        $classId = $this->queryInt('class_id');
        $class = $classId ? ClassRoom::find($classId) : null;
        $f = $this->filters();
        $this->view('students/print', [
            'pageTitle' => __('liste_des_eleves'),
            'class'     => $class,
            'students'  => Student::search($f),
        ], 'print');
    }

    /** بحث سريع (JSON) لاختيار التلميذ في نماذج الدفع وغيرها */
    public function apiSearch(): void
    {
        $q = mb_substr((string) $this->query('q', ''), 0, 60);
        $classId = $this->queryInt('class_id');
        if (mb_strlen($q) < 1 && !$classId) {
            $this->json(['ok' => true, 'items' => []]);
        }
        $items = Student::search(['q' => $q, 'class_id' => $classId, 'year_id' => SchoolYear::currentId(), 'status' => 'active'], new Paginator(1000, 15, 1));
        $this->json(['ok' => true, 'items' => array_map(static fn($s) => [
            'id' => (int) $s['id'], 'name' => $s['full_name'], 'number' => (string) $s['school_number'], 'class' => $s['class_name'],
        ], $items)]);
    }
}
