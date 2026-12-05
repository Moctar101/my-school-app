<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Core\Validator;
use App\Models\ClassRoom;
use App\Models\Curriculum;
use App\Models\Result;
use App\Models\SchoolYear;
use App\Models\Student;

/** إدارة الأقسام والسنوات الدراسية */
final class ClassController extends Controller
{
    /** رسوم القسم: للمدير فقط. يعيد [القيمة, خطأ, هل أُرسلت] (فارغ = الرسوم العامة) */
    private function feeInput(): array
    {
        if (!can([Auth::ADMIN]) || !array_key_exists('monthly_fee', $_POST)) {
            return [null, null, false];
        }
        $raw = trim((string) $_POST['monthly_fee']);
        if ($raw === '') {
            return [null, null, true];
        }
        if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 10000000) {
            return [null, __('frais_de_la_classe_invalides'), true];
        }
        return [(float) $raw, null, true];
    }

    public function index(): void
    {
        $years = SchoolYear::all();
        $yearId = $this->queryInt('year_id', SchoolYear::currentId());
        $this->view('classes/index', [
            'pageTitle' => __('classes_et_annees'),
            'years'     => $years,
            'yearId'    => $yearId,
            'classes'   => ClassRoom::forYear($yearId),
            'allClasses' => ClassRoom::all(),
            'currentId' => SchoolYear::currentId(),
            'levelGroups' => Curriculum::levelGroups((string) (\App\Core\Tenant::school()['stage'] ?? 'both')),
        ]);
    }

    public function store(): void
    {
        [$d, $err] = Validator::make($_POST, ['name' => 'required|string|max:50', 'school_year_id' => 'required|int|min:1',
            'level_code' => 'required|in:' . implode(',', array_keys(Curriculum::LEVELS)), 'series' => 'nullable|in:' . implode(',', array_keys(Curriculum::SERIES))]);
        if (!$err && !SchoolYear::find((int) $d['school_year_id'])) {
            $err['school_year_id'] = __('annee_scolaire_introuvable');
        }
        if (!$err && ClassRoom::existsInYear($d['name'], (int) $d['school_year_id'])) {
            $err['name'] = __('une_classe_porte_deja_ce_nom');
        }
        [$fee, $feeErr] = $this->feeInput();
        if ($feeErr) {
            $err['monthly_fee'] = $feeErr;
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/classes');
        }
        $series = Curriculum::normalizeSeries($d['level_code'], $d['series'] ?: null);
        $id = DB::insert('classes', ['name' => $d['name'], 'school_year_id' => $d['school_year_id'], 'level_code' => $d['level_code'], 'series' => $series, 'monthly_fee' => $fee]);
        // تجهيز مواد المستوى تلقائياً إن لم تكن موجودة
        Curriculum::applyTemplate(sid(), $d['level_code'], $series);
        Audit::log('create', 'class', $id, ['name' => $d['name']]);
        $this->flash('success', __('classe_ajoutee') . $d['name'] . '».');
        $this->redirect('/classes', ['year_id' => $d['school_year_id']]);
    }

    public function update(int $id): void
    {
        $c = ClassRoom::find($id) ?? $this->notFound();
        [$d, $err] = Validator::make($_POST, ['name' => 'required|string|max:50',
            'level_code' => 'required|in:' . implode(',', array_keys(Curriculum::LEVELS)), 'series' => 'nullable|in:' . implode(',', array_keys(Curriculum::SERIES))]);
        if (!$err && ClassRoom::existsInYear($d['name'], (int) $c['school_year_id'], $id)) {
            $err['name'] = __('une_classe_porte_deja_ce_nom');
        }
        [$fee, $feeErr, $feeSent] = $this->feeInput();
        if ($feeErr) {
            $err['monthly_fee'] = $feeErr;
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/classes');
        }
        $series = Curriculum::normalizeSeries($d['level_code'], $d['series'] ?: null);
        $row = ['name' => $d['name'], 'level_code' => $d['level_code'], 'series' => $series];
        if ($feeSent) {
            $row['monthly_fee'] = $fee;
        }
        DB::update('classes', $row, $id);
        Curriculum::applyTemplate(sid(), $d['level_code'], $series);
        Audit::log('update', 'class', $id, ['name' => $d['name']]);
        $this->flash('success', __('classe_enregistree'));
        $this->redirect('/classes', ['year_id' => $c['school_year_id']]);
    }

    public function destroy(int $id): void
    {
        $c = ClassRoom::find($id) ?? $this->notFound();
        $n = (int) DB::value('SELECT COUNT(*) FROM enrollments WHERE class_id = ? AND school_id = ?', [$id, sid()]);
        if ($n > 0) {
            $this->flash('warning', __('msg.class_has_enrollments', ['n' => $n]));
            $this->back('/classes');
        }
        DB::delete('classes', $id);
        Audit::log('delete', 'class', $id, ['name' => $c['name']]);
        $this->flash('success', __('classe_supprimee'));
        $this->redirect('/classes', ['year_id' => $c['school_year_id']]);
    }

    /**
     * نقل أو ترحيل تلاميذ قسم:
     *  - إلى قسم من نفس السنة = نقل (يتغير قسم التسجيل نفسه، وتبقى الدرجات والدفعات معه).
     *  - إلى قسم من سنة أخرى = ترحيل: تسجيل جديد في السنة الجديدة، ويبقى تسجيل السنة الماضية
     *    بقسمه ونتائجه ودفعاته كما هو، مع حفظ قرار نهاية السنة (ينتقل / يعيد) ومعدله.
     */
    public function move(int $id): void
    {
        $from = ClassRoom::find($id) ?? $this->notFound();
        $to = ClassRoom::find((int) ($_POST['target_class_id'] ?? 0));
        if (!$to || (int) $to['id'] === $id) {
            $this->flash('danger', __('choisissez_une_autre_classe_de_destinati'));
            $this->back('/classes');
        }
        $sameYear = (int) $to['school_year_id'] === (int) $from['school_year_id'];
        $who = in_array($_POST['who'] ?? 'all', ['passed', 'failed'], true) ? $_POST['who'] : 'all';

        // القرارات السنوية (تُحسب مرة واحدة): enrollment_id => [decision, avg]
        $annual = [];
        $pending = 0;
        if ($who !== 'all' || !$sameYear) {
            foreach (Result::annual($from)['rows'] as $r) {
                $annual[(int) $r['student']['enrollment_id']] = $r;
                if ($r['decision'] === null) {
                    $pending++;
                }
            }
        }
        $want = $who === 'passed' ? 'pass' : ($who === 'failed' ? 'repeat' : null);
        $selected = [];
        foreach (Student::byClass($id) as $st) {
            $r = $annual[(int) $st['enrollment_id']] ?? null;
            if ($want === null || ($r && $r['decision'] === $want)) {
                $selected[] = $st;
            }
        }
        if (!$selected && $want !== null && $pending > 0) {
            $this->flash('warning', __('msg.move_pending', ['n' => $pending, 'class' => $from['name']]));
            $this->back('/classes');
        }

        $n = 0;
        $already = 0;
        DB::transaction(static function () use ($selected, $annual, $to, $sameYear, &$n, &$already) {
            foreach ($selected as $st) {
                $enrId = (int) $st['enrollment_id'];
                if ($sameYear) {
                    DB::update('enrollments', ['class_id' => (int) $to['id']], $enrId);
                    $n++;
                    continue;
                }
                // حفظ قرار نهاية السنة في تسجيل السنة الماضية
                $r = $annual[$enrId] ?? null;
                if ($r && $r['decision'] !== null) {
                    DB::update('enrollments', ['decision' => $r['decision'],
                        'annual_avg' => $r['avg']], $enrId);
                }
                if (Student::enrollment((int) $st['id'], (int) $to['school_year_id'])) {
                    $already++;
                    continue;
                }
                // الرسوم الخاصة (تخفيض/إعفاء) تُنقل مع التلميذ إلى السنة الجديدة
                DB::insert('enrollments', ['student_id' => (int) $st['id'], 'school_year_id' => (int) $to['school_year_id'],
                    'class_id' => (int) $to['id'], 'monthly_fee' => $st['monthly_fee'], 'fee_note' => $st['fee_note']]);
                $n++;
            }
        });
        Audit::log('update', 'class', $id, ['moved_to' => $to['id'], 'count' => $n, 'who' => $who, 'same_year' => $sameYear]);
        $msg = __($sameYear ? 'msg.moved' : 'msg.promoted', ['n' => $n, 'from' => $from['name'], 'to' => $to['name'] . ' — ' . $to['year_name']]);
        if ($already) {
            $msg .= ' ' . __('msg.moved_already', ['n' => $already]);
        }
        if ($pending && $want !== null) {
            $msg .= ' ' . __('msg.moved_pending', ['n' => $pending]);
        }
        $this->flash('success', $msg);
        $this->back('/classes');
    }

    // ---------------- السنوات الدراسية ----------------

    private function validateYear(): array
    {
        [$d, $err] = Validator::make($_POST, ['name' => 'required|string|max:50', 'start_year' => 'required|int|min:2000|max:2100']);
        return [$d, $err];
    }

    public function storeYear(): void
    {
        [$d, $err] = $this->validateYear();
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/classes');
        }
        // تثبيت السنة الحالية قبل الإضافة: سنة جديدة لا تصبح «حالية» إلا بطلب صريح
        if (!(int) Settings::get('current_year_id', 0) && SchoolYear::currentId()) {
            Settings::set('current_year_id', (string) SchoolYear::currentId());
        }
        $id = DB::insert('school_years', ['name' => $d['name'], 'start_year' => $d['start_year']]);
        if (!empty($_POST['copy_classes_from'])) {
            $src = (int) $_POST['copy_classes_from'];
            foreach (ClassRoom::forYear($src) as $c) {
                DB::insert('classes', ['name' => $c['name'], 'school_year_id' => $id, 'level_code' => $c['level_code'], 'series' => $c['series'], 'monthly_fee' => $c['monthly_fee']]);
            }
        }
        if (!empty($_POST['make_current'])) {
            Settings::set('current_year_id', (string) $id);
        }
        Audit::log('create', 'year', $id, ['name' => $d['name']]);
        $this->flash('success', __('annee_scolaire_ajoutee') . $d['name'] . '».');
        $this->redirect('/classes', ['year_id' => $id]);
    }

    public function updateYear(int $id): void
    {
        SchoolYear::find($id) ?? $this->notFound();
        [$d, $err] = $this->validateYear();
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->back('/classes');
        }
        DB::update('school_years', ['name' => $d['name'], 'start_year' => $d['start_year']], $id);
        Audit::log('update', 'year', $id, ['name' => $d['name']]);
        $this->flash('success', __('annee_scolaire_enregistree'));
        $this->redirect('/classes', ['year_id' => $id]);
    }

    public function setCurrentYear(int $id): void
    {
        $y = SchoolYear::find($id) ?? $this->notFound();
        Settings::set('current_year_id', (string) $id);
        Audit::log('settings', 'year', $id, ['current' => $y['name']]);
        $this->flash('success', __('p60') . $y['name'] . __('est_maintenant_l_annee_scolaire_en'));
        $this->redirect('/classes', ['year_id' => $id]);
    }

    public function destroyYear(int $id): void
    {
        $y = SchoolYear::find($id) ?? $this->notFound();
        if ((int) DB::value('SELECT COUNT(*) FROM classes WHERE school_year_id = ? AND school_id = ?', [$id, sid()]) > 0) {
            $this->flash('warning', __('impossible_de_supprimer_une_annee_qui'));
            $this->back('/classes');
        }
        if ($id === SchoolYear::currentId()) {
            $this->flash('warning', __('impossible_de_supprimer_l_annee_en'));
            $this->back('/classes');
        }
        DB::delete('school_years', $id);
        Audit::log('delete', 'year', $id, ['name' => $y['name']]);
        $this->flash('success', __('annee_supprimee'));
        $this->redirect('/classes');
    }
}
