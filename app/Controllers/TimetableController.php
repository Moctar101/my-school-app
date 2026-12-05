<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Models\ClassRoom;
use App\Models\Teacher;
use App\Models\Timetable;

/**
 * جدول الحصص: الإعداد (الأيام والأوقات)، الساعات الأسبوعية، أوقات عدم تفرغ الأساتذة،
 * التعديل اليدوي (سحب وإفلات / لمس)، التوزيع الآلي في المتصفح، والطباعة A4 لكل قسم ولكل أستاذ.
 */
final class TimetableController extends Controller
{
    private const JS = 'js/timetable.js';

    /** المحرر: جدول قسم واحد مع بيانات المدرسة كاملة لكشف التعارض */
    public function index(): void
    {
        $classes = Timetable::classes();
        $classId = $this->queryInt('class_id') ?: (int) ($classes[0]['id'] ?? 0);
        $class = $classId ? ClassRoom::find($classId) : null;
        $this->view('timetable/index', [
            'pageTitle' => __('tt.title'), 'classes' => $classes, 'class' => $class,
            'payload' => $class ? Timetable::payload() : null, 'scripts' => [self::JS],
        ]);
    }

    /** حفظ جدول قسم (من المحرر) — data = JSON [{day,num,subject_id,pinned}] */
    public function save(): void
    {
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0));
        if (!$class || !in_array((int) $class['id'], array_map(static fn($c) => (int) $c['id'], Timetable::classes()), true)) {
            $this->json(['ok' => false, 'errors' => [__('tt.err.class')]], 422);
        }
        $cid = (int) $class['id'];
        $rows = json_decode((string) ($_POST['data'] ?? ''), true);
        if (!is_array($rows) || count($rows) > 200) {
            $this->json(['ok' => false, 'errors' => [__('tt.err.invalid')]], 422);
        }
        $rows = array_map(static fn($r) => (is_array($r) ? $r : []) + ['class_id' => $cid], $rows);
        $errors = Timetable::validate($rows, [$cid], $clean);
        if ($errors) {
            $this->json(['ok' => false, 'errors' => array_slice($errors, 0, 12)], 422);
        }
        Timetable::replace([$cid], $clean);
        Audit::log('update', 'timetable', $cid, ['class' => $class['name'], 'sessions' => count($clean)]);
        $this->json(['ok' => true, 'message' => __('tt.saved', ['n' => count($clean)])]);
    }

    // ---------------- الإعداد ----------------

    public function setup(): void
    {
        $this->view('timetable/setup', ['pageTitle' => __('tt.setup'), 'days' => Timetable::days(), 'periods' => Timetable::periods()]);
    }

    public function saveSetup(): void
    {
        $days = array_values(array_filter(array_map('intval', (array) ($_POST['days'] ?? [])), static fn($d) => $d >= 1 && $d <= 7));
        $starts = (array) ($_POST['start'] ?? []);
        $ends = (array) ($_POST['end'] ?? []);
        $periods = [];
        $err = [];
        if (!$days) {
            $err[] = __('tt.err.no_days');
        }
        $n = 0;
        foreach ($starts as $i => $s) {
            $s = trim((string) $s);
            $e = trim((string) ($ends[$i] ?? ''));
            if ($s === '' && $e === '') {
                continue;
            }
            $n++;
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $e) || $e <= $s) {
                $err[] = __('tt.err.time', ['n' => $n]);
                continue;
            }
            if ($periods && $s < end($periods)[2]) {
                $err[] = __('tt.err.overlap', ['n' => $n]);
            }
            $periods[] = [$n, $s, $e];
        }
        if (!$periods) {
            $err[] = __('tt.err.no_periods');
        }
        if ($n > Timetable::MAX_PERIODS) {
            $err[] = __('tt.err.max_periods', ['n' => Timetable::MAX_PERIODS]);
        }
        if ($err) {
            $this->flash('danger', implode("\n", array_unique($err)));
            $this->redirect('/timetable/setup');
        }
        sort($days);
        DB::transaction(static function () use ($days, $periods) {
            Settings::set('tt_days', implode(',', $days));
            DB::run('DELETE FROM tt_periods WHERE school_id = ?', [sid()]);
            foreach ($periods as [$num, $s, $e]) {
                DB::insert('tt_periods', ['school_id' => sid(), 'num' => $num, 'start_time' => $s, 'end_time' => $e]);
            }
            // حصص خارج الأيام أو الحصص الجديدة تُحذف
            DB::run('DELETE FROM tt_entries WHERE school_id = ? AND (day NOT IN (' . DB::placeholders($days) . ') OR num > ?)', [sid(), ...$days, count($periods)]);
            DB::run('DELETE FROM tt_unavailable WHERE school_id = ? AND (day NOT IN (' . DB::placeholders($days) . ') OR num > ?)', [sid(), ...$days, count($periods)]);
        });
        Audit::log('settings', 'timetable', null, ['days' => implode(',', $days), 'periods' => count($periods)]);
        $this->flash('success', __('tt.setup_saved'));
        $this->redirect('/timetable/setup');
    }

    // ---------------- الساعات الأسبوعية ----------------

    public function hours(): void
    {
        $classes = Timetable::classes();
        $class = ClassRoom::find($this->queryInt('class_id') ?: (int) ($classes[0]['id'] ?? 0));
        $this->view('timetable/hours', [
            'pageTitle' => __('tt.hours'), 'classes' => $classes, 'class' => $class,
            'lessons' => $class ? Timetable::lessons($class) : [],
            'slots' => count(Timetable::days()) * count(Timetable::periods()),
        ]);
    }

    public function saveHours(): void
    {
        $class = ClassRoom::find((int) ($_POST['class_id'] ?? 0)) ?? $this->notFound();
        $lessons = Timetable::lessons($class);
        $in = (array) ($_POST['hours'] ?? []);
        DB::transaction(static function () use ($class, $lessons, $in) {
            foreach ($lessons as $sid => $l) {
                if (!array_key_exists($sid, $in)) {
                    continue;
                }
                $h = max(0, min(20, (int) $in[$sid]));
                if ($h === $l['default_hours']) {
                    DB::run('DELETE FROM tt_hours WHERE school_id = ? AND class_id = ? AND subject_id = ?', [sid(), (int) $class['id'], $sid]);
                } else {
                    DB::run('INSERT INTO tt_hours (school_id, class_id, subject_id, hours) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE hours = VALUES(hours)',
                        [sid(), (int) $class['id'], $sid, $h]);
                }
            }
        });
        Audit::log('update', 'timetable', (int) $class['id'], ['hours' => $class['name']]);
        $this->flash('success', __('tt.hours_saved'));
        $this->redirect('/timetable/hours', ['class_id' => $class['id']]);
    }

    // ---------------- أوقات عدم التفرغ ----------------

    public function availability(): void
    {
        $teachers = Timetable::teachers();
        $tid = $this->queryInt('employee_id') ?: (int) ($teachers[0]['id'] ?? 0);
        $teacher = null;
        foreach ($teachers as $t) {
            if ((int) $t['id'] === $tid) {
                $teacher = $t;
            }
        }
        $this->view('timetable/availability', [
            'pageTitle' => __('tt.availability'), 'teachers' => $teachers, 'teacher' => $teacher,
            'days' => Timetable::days(), 'periods' => Timetable::periods(),
            'off' => $teacher ? array_flip(Timetable::unavailable((int) $teacher['id'])[(int) $teacher['id']] ?? []) : [],
        ]);
    }

    public function saveAvailability(): void
    {
        $tid = (int) ($_POST['employee_id'] ?? 0);
        $ok = in_array($tid, array_map(static fn($t) => (int) $t['id'], Timetable::teachers()), true);
        if (!$ok) {
            $this->notFound();
        }
        $days = array_flip(Timetable::days());
        $periods = Timetable::periods();
        $off = [];
        foreach ((array) ($_POST['off'] ?? []) as $slot) {
            if (preg_match('/^(\d)-(\d)$/', (string) $slot, $m) && isset($days[(int) $m[1]]) && isset($periods[(int) $m[2]])) {
                $off[] = [(int) $m[1], (int) $m[2]];
            }
        }
        DB::transaction(static function () use ($tid, $off) {
            DB::run('DELETE FROM tt_unavailable WHERE school_id = ? AND employee_id = ?', [sid(), $tid]);
            foreach ($off as [$d, $n]) {
                DB::insert('tt_unavailable', ['school_id' => sid(), 'employee_id' => $tid, 'day' => $d, 'num' => $n]);
            }
        });
        // تنبيه: حصص موزعة تقع الآن في وقت عدم التفرغ
        $clash = (int) DB::value(
            'SELECT COUNT(*) FROM tt_entries t JOIN tt_unavailable u ON u.employee_id = t.employee_id AND u.day = t.day AND u.num = t.num
             WHERE t.school_id = ? AND t.employee_id = ?', [sid(), $tid]
        );
        Audit::log('update', 'timetable', $tid, ['availability' => count($off)]);
        $this->flash($clash ? 'warning' : 'success', $clash ? __('tt.avail_clash', ['n' => $clash]) : __('tt.avail_saved'));
        $this->redirect('/timetable/availability', ['employee_id' => $tid]);
    }

    // ---------------- التوزيع الآلي ----------------

    public function generate(): void
    {
        $this->view('timetable/generate', ['pageTitle' => __('tt.generate'), 'payload' => Timetable::payload(), 'scripts' => [self::JS]]);
    }

    /** حفظ ناتج المولّد: كل الأقسام دفعة واحدة (الحصص المثبتة ضمنها كما هي) */
    public function saveGenerated(): void
    {
        $rows = json_decode((string) ($_POST['data'] ?? ''), true);
        if (!is_array($rows) || count($rows) > 5000) {
            $this->json(['ok' => false, 'errors' => [__('tt.err.invalid')]], 422);
        }
        $classIds = array_map(static fn($c) => (int) $c['id'], Timetable::classes());
        $errors = Timetable::validate(array_filter($rows, 'is_array'), $classIds, $clean);
        if ($errors) {
            $this->json(['ok' => false, 'errors' => array_slice($errors, 0, 12)], 422);
        }
        Timetable::replace($classIds, $clean);
        Audit::log('update', 'timetable', null, ['generated' => count($clean)]);
        $this->json(['ok' => true, 'message' => __('tt.saved', ['n' => count($clean)])]);
    }

    // ---------------- الطباعة ----------------

    public function print(): void
    {
        $sheets = [];
        $mode = $this->query('all');
        if ($mode === 'classes' || $this->queryInt('class_id')) {
            foreach (Timetable::classes() as $c) {
                if ($mode === 'classes' || (int) $c['id'] === $this->queryInt('class_id')) {
                    $sheets[] = ['title' => __('tt.of_class', ['name' => $c['name']]), 'entries' => Timetable::entries((int) $c['id']), 'by' => 'class'];
                }
            }
        } else {
            foreach (Timetable::teachers() as $t) {
                if ($mode === 'teachers' || (int) $t['id'] === $this->queryInt('employee_id')) {
                    $sheets[] = ['title' => __('tt.of_teacher', ['name' => $t['full_name']]), 'entries' => Timetable::entries(null, (int) $t['id']), 'by' => 'teacher'];
                }
            }
        }
        if (!$sheets) {
            $this->notFound();
        }
        $this->view('timetable/print', ['pageTitle' => __('tt.title'), 'sheets' => $sheets, 'days' => Timetable::days(),
            'periods' => Timetable::periods(), 'backUrl' => url('/timetable')], 'print');
    }

    /** الأستاذ: جدوله الأسبوعي */
    public function mine(): void
    {
        $me = Teacher::me();
        if (!$me) {
            $this->notFound();
        }
        $data = ['pageTitle' => __('tt.my'), 'days' => Timetable::days(), 'periods' => Timetable::periods(),
            'entries' => Timetable::entries(null, (int) $me['id']), 'current' => Timetable::currentFor((int) $me['id'])];
        if ($this->query('print') === '1') {
            $this->view('timetable/print', $data + ['sheets' => [['title' => __('tt.of_teacher', ['name' => $me['full_name']]), 'entries' => $data['entries'], 'by' => 'teacher']],
                'backUrl' => url('/teacher/timetable')], 'print');
            return;
        }
        $this->view('timetable/mine', $data);
    }

    /** للتلميح فقط: هل في القسم مواد بلا أستاذ؟ */
    public static function missingTeachers(array $class): int
    {
        return count(array_filter(Timetable::lessons($class), static fn($l) => $l['hours'] > 0 && !$l['teacher_id']));
    }
}
