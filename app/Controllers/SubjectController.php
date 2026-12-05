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
            $levels[$r['level_code']] = Curriculum::levels()[$r['level_code']] ?? $r['level_code'];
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
            'SELECT s.*, (SELECT COUNT(*) FROM results r WHERE r.subject_id = s.id AND r.school_id = s.school_id) AS results_count,
                    (SELECT COUNT(*) FROM subject_plans p WHERE p.subject_id = s.id AND p.school_id = s.school_id) AS plans_count
             FROM subjects s WHERE s.school_id = ? ORDER BY s.display_order, s.id',
            [sid()]
        );
        $this->view('subjects/index', [
            'pageTitle' => __('matieres_et_coefficients'), 'levels' => $levels, 'level' => $level, 'series' => $series,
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
            $err['name_ar'] = __('une_matiere_porte_deja_ce_nom');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back2();
        }
        $id = DB::insert('subjects', $d + ['max_score' => 20, 'coefficient' => 1, 'display_order' => 50]);
        Audit::log('create', 'subject', $id, ['name' => $d['name_ar']]);
        $this->flash('success', __('matiere_ajoutee') . $d['name_ar'] . __('ajoutez_la_maintenant_aux_niveaux_ou'));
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
        $this->flash('success', __('matiere_enregistree'));
        $this->back2();
    }

    public function destroy(int $id): void
    {
        $s = DB::find('subjects', $id) ?? $this->notFound();
        if ((int) DB::value('SELECT COUNT(*) FROM results WHERE subject_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('warning', __('impossible_de_supprimer_une_matiere_qui'));
            $this->back2();
        }
        // خطط المستويات وإسناد الأساتذة تُحذف معها تلقائياً (ON DELETE CASCADE)
        DB::delete('subjects', $id);
        Audit::log('delete', 'subject', $id, ['name' => $s['name_ar']]);
        $this->flash('success', __('matiere_supprimee'));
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
            $this->flash('danger', __('donnees_invalides'));
            $this->back2();
        }
        if (DB::value("SELECT id FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series,'') = ? AND subject_id = ?", [sid(), $level, $series, $subjectId])) {
            $this->flash('warning', __('la_matiere_existe_deja_a_ce'));
            $this->back2();
        }
        $d = $this->planInput();
        DB::insert('subject_plans', $d + ['level_code' => $level, 'series' => $series ?: null, 'subject_id' => $subjectId]);
        Audit::log('create', 'subject', $subjectId, ['level' => $level, 'series' => $series]);
        $this->flash('success', __('matiere_ajoutee_a') . Curriculum::levelLabel($level, $series ?: null) . '.');
        $this->back2($level, $series ?: null);
    }

    public function updatePlan(int $id): void
    {
        $p = DB::find('subject_plans', $id) ?? $this->notFound();
        $d = $this->planInput();
        DB::update('subject_plans', $d, $id);
        Audit::log('update', 'subject', (int) $p['subject_id'], ['level' => $p['level_code'], 'coef' => $d['coefficient'], 'max' => $d['max_score']]);
        $this->flash('success', __('enregistre_2'));
        $this->back2($p['level_code'], $p['series']);
    }

    public function destroyPlan(int $id): void
    {
        $p = DB::find('subject_plans', $id) ?? $this->notFound();
        DB::delete('subject_plans', $id);
        Audit::log('delete', 'subject', (int) $p['subject_id'], ['level' => $p['level_code']]);
        $this->flash('success', __('matiere_retiree_de_ce_niveau_les'));
        $this->back2($p['level_code'], $p['series']);
    }

    public function applyTemplate(): void
    {
        $level = (string) ($_POST['level_code'] ?? '');
        $series = (string) ($_POST['series'] ?? '');
        if (!isset(Curriculum::LEVELS[$level])) {
            $this->flash('danger', __('niveau_invalide'));
            $this->back2();
        }
        $series = Curriculum::normalizeSeries($level, $series ?: null);
        $overwrite = ($_POST['mode'] ?? '') === 'reset';
        $r = Curriculum::applyTemplate(sid(), $level, $series, $overwrite);
        Audit::log('update', 'subject', null, ['template' => $level, 'series' => $series] + $r);
        $msg = [];
        if ($r['added']) {
            $msg[] = __('msg.subjects_added', ['n' => $r['added']]);
        }
        if ($r['updated']) {
            $msg[] = __('msg.subjects_updated', ['n' => $r['updated']]);
        }
        $this->flash('success', $msg ? implode(__('et'), $msg) . __('selon_le_modele') : __('les_matieres_et_coefficients_corresponde'));
        $this->back2($level, $series);
    }
}
