<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Tenant;
use App\Core\Validator;
use App\Models\Curriculum;

/** المواد والضوارب لكل مستوى وشعبة */
final class SubjectController extends Controller
{
    private function selection(): array
    {
        $levels = Curriculum::levelsForStage((string) (Tenant::school()['stage'] ?? 'both'));
        // أضف المستويات المستعملة فعلاً في الأقسام
        foreach (DB::all("SELECT DISTINCT level_code FROM classes WHERE school_id = ? AND level_code IS NOT NULL AND level_code <> ''", [sid()]) as $r) {
            $levels[$r['level_code']] = Curriculum::LEVELS[$r['level_code']] ?? $r['level_code'];
        }
        uksort($levels, static fn($a, $b) => array_search($a, array_keys(Curriculum::LEVELS)) <=> array_search($b, array_keys(Curriculum::LEVELS)));
        $level = array_key_exists((string) $this->query('level'), $levels) ? $this->query('level') : (string) array_key_first($levels);
        $series = Curriculum::normalizeSeries($level, $this->query('series') !== null ? (string) $this->query('series') : null);
        return [$levels, $level, $series];
    }

    public function index(): void
    {
        [$levels, $level, $series] = $this->selection();
        $plan = $level ? DB::all(
            "SELECT sp.*, s.name_ar, s.name_fr FROM subject_plans sp JOIN subjects s ON s.id = sp.subject_id
             WHERE sp.school_id = ? AND sp.level_code = ? AND COALESCE(sp.series, '') = ? ORDER BY sp.display_order, s.id",
            [sid(), $level, (string) $series]
        ) : [];
        $subjects = DB::all(
            'SELECT s.*, (SELECT COUNT(*) FROM Results r WHERE r.subject_id = s.id AND r.school_id = s.school_id) AS results_count,
                    (SELECT COUNT(*) FROM subject_plans p WHERE p.subject_id = s.id AND p.school_id = s.school_id) AS plans_count
             FROM subjects s WHERE s.school_id = ? ORDER BY s.display_order, s.id',
            [sid()]
        );
        $this->view('subjects/index', [
            'pageTitle' => 'المواد والضوارب', 'levels' => $levels, 'level' => $level, 'series' => $series,
            'plan' => $plan, 'subjects' => $subjects, 'primary' => Curriculum::isPrimary($level),
        ]);
    }

    private function back2(?string $level = null, ?string $series = null): void
    {
        $this->redirect('/subjects', ['level' => $level ?? ($_POST['level_code'] ?? null), 'series' => $series ?? ($_POST['series'] ?? null)]);
    }

    // ---------- المواد (الأسماء) ----------
    public function store(): void
    {
        [$d, $err] = Validator::make($_POST, ['name_ar' => 'required|string|max:100', 'name_fr' => 'nullable|string|max:100']);
        if (!$err && DB::value('SELECT id FROM subjects WHERE school_id = ? AND name_ar = ?', [sid(), $d['name_ar']])) {
            $err['name_ar'] = 'توجد مادة بهذا الاسم.';
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back2();
        }
        $id = DB::insert('subjects', $d + ['max_score' => 20, 'coefficient' => 1, 'display_order' => 50]);
        Audit::log('create', 'subject', $id, ['name' => $d['name_ar']]);
        $this->flash('success', 'تمت إضافة المادة «' . $d['name_ar'] . '». أضفها الآن إلى المستويات التي تُدرَّس فيها.');
        $this->back2();
    }

    public function update(int $id): void
    {
        DB::find('subjects', $id) ?? $this->notFound();
        [$d, $err] = Validator::make($_POST, ['name_ar' => 'required|string|max:100', 'name_fr' => 'nullable|string|max:100']);
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back2();
        }
        DB::update('subjects', $d, $id);
        Audit::log('update', 'subject', $id, ['name' => $d['name_ar']]);
        $this->flash('success', 'تم حفظ المادة.');
        $this->back2();
    }

    public function destroy(int $id): void
    {
        $s = DB::find('subjects', $id) ?? $this->notFound();
        if ((int) DB::value('SELECT COUNT(*) FROM Results WHERE subject_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('warning', 'لا يمكن حذف مادة لها درجات مسجلة.');
            $this->back2();
        }
        DB::run('DELETE FROM subject_plans WHERE subject_id = ? AND school_id = ?', [$id, sid()]);
        DB::delete('subjects', $id);
        Audit::log('delete', 'subject', $id, ['name' => $s['name_ar']]);
        $this->flash('success', 'تم حذف المادة.');
        $this->back2();
    }

    // ---------- خطة المستوى (الضوارب والدرجات القصوى) ----------
    private function planInput(): array
    {
        [$d, $err] = Validator::make($_POST, [
            'max_score'     => 'required|numeric|min:1|max:1000',
            'coefficient'   => 'required|numeric|min:0|max:99',
            'display_order' => 'nullable|int|min:0|max:999',
        ]);
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back2();
        }
        $d['display_order'] = $d['display_order'] ?? 0;
        return $d;
    }

    public function addPlan(): void
    {
        $level = (string) ($_POST['level_code'] ?? '');
        $series = (string) Curriculum::normalizeSeries($level, (string) ($_POST['series'] ?? ''));
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        if (!isset(Curriculum::LEVELS[$level]) || !DB::find('subjects', $subjectId)) {
            $this->flash('danger', 'بيانات غير صالحة.');
            $this->back2();
        }
        if (DB::value("SELECT id FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series,'') = ? AND subject_id = ?", [sid(), $level, $series, $subjectId])) {
            $this->flash('warning', 'المادة موجودة في هذا المستوى.');
            $this->back2();
        }
        $d = $this->planInput();
        DB::insert('subject_plans', $d + ['level_code' => $level, 'series' => $series ?: null, 'subject_id' => $subjectId]);
        Audit::log('create', 'subject', $subjectId, ['level' => $level, 'series' => $series]);
        $this->flash('success', 'أضيفت المادة إلى ' . Curriculum::levelLabel($level, $series ?: null) . '.');
        $this->back2($level, $series ?: null);
    }

    public function updatePlan(int $id): void
    {
        $p = DB::find('subject_plans', $id) ?? $this->notFound();
        $d = $this->planInput();
        DB::update('subject_plans', $d, $id);
        Audit::log('update', 'subject', (int) $p['subject_id'], ['level' => $p['level_code'], 'coef' => $d['coefficient'], 'max' => $d['max_score']]);
        $this->flash('success', 'تم الحفظ.');
        $this->back2($p['level_code'], $p['series']);
    }

    public function destroyPlan(int $id): void
    {
        $p = DB::find('subject_plans', $id) ?? $this->notFound();
        DB::delete('subject_plans', $id);
        Audit::log('delete', 'subject', (int) $p['subject_id'], ['level' => $p['level_code']]);
        $this->flash('success', 'أزيلت المادة من هذا المستوى (الدرجات المسجلة لم تُحذف).');
        $this->back2($p['level_code'], $p['series']);
    }

    public function applyTemplate(): void
    {
        $level = (string) ($_POST['level_code'] ?? '');
        $series = (string) ($_POST['series'] ?? '');
        if (!isset(Curriculum::LEVELS[$level])) {
            $this->flash('danger', 'مستوى غير صالح.');
            $this->back2();
        }
        $series = Curriculum::normalizeSeries($level, $series ?: null);
        $overwrite = ($_POST['mode'] ?? '') === 'reset';
        $r = Curriculum::applyTemplate(sid(), $level, $series, $overwrite);
        Audit::log('update', 'subject', null, ['template' => $level, 'series' => $series] + $r);
        $msg = [];
        if ($r['added']) {
            $msg[] = "أضيفت {$r['added']} مادة";
        }
        if ($r['updated']) {
            $msg[] = "عُدّلت قيم {$r['updated']} مادة";
        }
        $this->flash('success', $msg ? implode(' و', $msg) . ' حسب القالب.' : 'المواد والضوارب مطابقة للقالب مسبقاً.');
        $this->back2($level, $series);
    }
}
