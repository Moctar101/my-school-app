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
            'status'   => in_array($status, ['active', 'inactive', ''], true) ? $status : 'active',
            'gender'   => in_array($this->query('gender'), ['male', 'female'], true) ? $this->query('gender') : '',
        ];
    }

    public function index(): void
    {
        $f = $this->filters();
        $pg = new Paginator(Student::count($f), 30);
        $this->view('students/index', [
            'pageTitle' => 'التلاميذ',
            'students'  => Student::search($f, $pg),
            'classes'   => ClassRoom::forYear(),
            'f'         => $f,
            'pg'        => $pg,
        ]);
    }

    public function show(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound('التلميذ غير موجود.');
        $year = SchoolYear::current();
        $data = ['pageTitle' => $s['full_name'], 's' => $s, 'months' => SchoolYear::months($year)];

        if (can([Auth::ADMIN, Auth::ACCOUNTANT])) {
            [$from, $to] = SchoolYear::range($year);
            $data['paid'] = Payment::paidMap($id, $from, $to);
        }
        if (can([Auth::ADMIN, Auth::OBSERVER])) {
            $data['absences'] = DB::all(
                'SELECT a.*, sub.name_ar AS subject_name FROM attendance_students a LEFT JOIN subjects sub ON sub.id = a.subject_id
                 WHERE a.student_id = ? AND a.school_id = ? ORDER BY a.date DESC LIMIT 60',
                [$id, sid()]
            );
            $rows = DB::all(
                'SELECT r.term, r.exam_type, r.score, sub.name_ar, sub.max_score FROM Results r
                 JOIN subjects sub ON sub.id = r.subject_id
                 WHERE r.student_id = ? AND r.academic_year_id = ? AND r.school_id = ? ORDER BY sub.display_order',
                [$id, SchoolYear::currentId(), sid()]
            );
            $byTerm = [];
            foreach ($rows as $r) {
                $byTerm[$r['term']][] = $r;
            }
            $data['resultsByTerm'] = $byTerm;
        }
        $this->view('students/show', $data);
    }

    public function create(): void
    {
        $this->view('students/form', [
            'pageTitle' => 'إضافة تلميذ',
            's'         => ['school_number' => Student::nextSchoolNumber(), 'class_id' => $this->queryInt('class_id'), 'status' => 'active'],
            'classes'   => ClassRoom::forYear(),
        ]);
    }

    public function edit(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        $this->view('students/form', [
            'pageTitle' => 'تعديل بيانات التلميذ',
            's'         => $s,
            'classes'   => ClassRoom::all(),
        ]);
    }

    private function validate(int $exceptId = 0): array
    {
        [$d, $errors] = Validator::make($_POST, [
            'full_name'      => 'required|string|min:3|max:150',
            'gender'         => 'required|in:male,female',
            'birth_date'     => 'nullable|date',
            'national_id'    => 'nullable|digits:10',
            'school_number'  => 'required|digits_between:1,12',
            'class_id'       => 'required|int|min:1',
            'guardian_name'  => 'nullable|string|max:150',
            'guardian_phone' => 'nullable|phone',
            'status'         => 'required|in:active,inactive',
        ] + (can([Auth::ADMIN]) ? [
            'monthly_fee'    => 'nullable|numeric|min:0|max:10000000',
            'fee_note'       => 'nullable|string|max:100',
        ] : []));
        if (!$errors) {
            if (!ClassRoom::find((int) $d['class_id'])) {
                $errors['class_id'] = 'القسم المختار غير موجود.';
            }
            if ($d['national_id'] !== null && Student::duplicateField('national_id', (string) $d['national_id'], $exceptId)) {
                $errors['national_id'] = 'الرقم الوطني مسجل لتلميذ آخر.';
            }
            if (Student::duplicateField('school_number', (string) $d['school_number'], $exceptId)) {
                $errors['school_number'] = 'الرقم المدرسي مستخدم لتلميذ آخر.';
            }
            if ($d['birth_date'] && $d['birth_date'] > today()) {
                $errors['birth_date'] = 'تاريخ الميلاد لا يمكن أن يكون في المستقبل.';
            }
        }
        return [$d, $errors];
    }

    public function store(): void
    {
        [$d, $errors] = $this->validate();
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
        $d['photo'] = $photo;
        $d['registration_date'] = today();
        $d['created_by'] = Auth::id();
        $id = DB::insert('students', $d);
        Audit::log('create', 'student', $id, ['name' => $d['full_name']]);
        $this->clearOld();
        $this->flash('success', 'تمت إضافة التلميذ «' . $d['full_name'] . '».');
        if (isset($_POST['add_another'])) {
            $this->redirect('/students/create', ['class_id' => $d['class_id']]);
        }
        $this->redirect('/students/' . $id);
    }

    public function update(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        [$d, $errors] = $this->validate($id);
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
        DB::update('students', $d, $id);
        Audit::log('update', 'student', $id, ['name' => $d['full_name']]);
        $this->clearOld();
        $this->flash('success', 'تم حفظ التعديلات.');
        $this->redirect('/students/' . $id);
    }

    public function destroy(int $id): void
    {
        $s = Student::find($id) ?? $this->notFound();
        $hasPayments = (int) DB::value('SELECT COUNT(*) FROM payments WHERE student_id = ? AND school_id = ?', [$id, sid()]);
        if ($hasPayments > 0) {
            $this->flash('warning', 'لا يمكن حذف تلميذ لديه دفعات مسجلة. غيّر حالته إلى «غير نشط» بدلاً من ذلك.');
            $this->redirect('/students/' . $id);
        }
        DB::transaction(static function () use ($id) {
            DB::run('DELETE FROM attendance_students WHERE student_id = ? AND school_id = ?', [$id, sid()]);
            DB::run('DELETE FROM Results WHERE student_id = ? AND school_id = ?', [$id, sid()]);
            DB::delete('students', $id);
        });
        Upload::remove('students', MediaController::normalize((string) $s['photo']));
        Audit::log('delete', 'student', $id, ['name' => $s['full_name']]);
        $this->flash('success', 'تم حذف التلميذ.');
        $this->redirect('/students');
    }

    public function export(): void
    {
        $f = $this->filters();
        Audit::log('export', 'student', null, ['class_id' => $f['class_id']]);
        $rows = array_map(static fn($s) => [
            $s['school_number'], $s['full_name'], gender_label($s['gender']), $s['birth_date'], $s['national_id'],
            $s['class_name'], $s['guardian_name'], $s['guardian_phone'], $s['status'] === 'active' ? 'نشط' : 'غير نشط',
            $s['monthly_fee'] === null ? '' : ((float) $s['monthly_fee'] > 0 ? $s['monthly_fee'] : 'معفى'), $s['fee_note'],
        ], Student::search($f));
        Csv::download('students', ['الرقم المدرسي', 'الاسم', 'الجنس', 'تاريخ الميلاد', 'الرقم الوطني', 'القسم', 'الوكيل', 'هاتف الوكيل', 'الحالة', 'رسوم خاصة', 'سبب التخفيض'], $rows);
    }

    public function printList(): void
    {
        $classId = $this->queryInt('class_id');
        $class = $classId ? ClassRoom::find($classId) : null;
        $f = $this->filters();
        $this->view('students/print', [
            'pageTitle' => 'لائحة التلاميذ',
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
