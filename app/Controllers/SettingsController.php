<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Settings;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\SchoolYear;

final class SettingsController extends Controller
{
    public function index(): void
    {
        $this->view('settings/index', ['pageTitle' => __('parametres'), 's' => Settings::all(), 'years' => SchoolYear::all(),
            'school' => \App\Core\Tenant::school()]);
    }

    public function update(): void
    {
        [$d, $err] = Validator::make($_POST, [
            'school_name'       => 'required|string|max:150',
            'school_name_fr'    => 'nullable|string|max:150',
            'school_slogan'     => 'nullable|string|max:150',
            'school_phone'      => 'nullable|string|max:40',
            'school_address'    => 'nullable|string|max:200',
            'dren'              => 'nullable|string|max:100',
            'iden'              => 'nullable|string|max:100',
            'director_name'     => 'nullable|string|max:150',
            'current_year_id'   => 'nullable|int|min:1',
            'year_start_month'  => 'required|int|min:1|max:12',
            'year_months_count' => 'required|int|min:1|max:12',
            'monthly_fee'       => 'required|numeric|min:0|max:10000000',
            'late_day'          => 'required|int|min:1|max:28',
            'grade_scale'       => 'required|in:10,20',
            'primary_pass'      => 'nullable|numeric|min:0|max:20',
            'secondary_pass'    => 'required|numeric|min:0|max:20',
            'comp_weight'       => 'required|numeric|min:0|max:5',
            'term_w1'           => 'nullable|numeric|min:0|max:5',
            'term_w2'           => 'nullable|numeric|min:0|max:5',
            'term_w3'           => 'nullable|numeric|min:0|max:5',
            'purge_after_days'  => 'nullable|int|min:0|max:3650',
            'transcript_lang_primary'   => 'nullable|in:ar,fr,bi',
            'transcript_lang_secondary' => 'nullable|in:ar,fr,bi',
            'wa_reminder'       => 'nullable|string|max:600',
            'wa_absence'        => 'nullable|string|max:600',
        ]);
        $stage = (string) ($_POST['stage'] ?? '');
        if (!array_key_exists($stage, \App\Models\Curriculum::STAGES)) {
            $err['stage'] = __('type_d_etablissement_invalide');
        }
        foreach (['term_w1', 'term_w2', 'term_w3'] as $k) {
            $d[$k] = ($d[$k] ?? '') === '' || $d[$k] === null ? '1' : $d[$k];   // فارغ = 1 (متوسط بسيط)
        }
        $d['purge_after_days'] ??= Settings::get('purge_after_days', '30');
        foreach (['transcript_lang_primary', 'transcript_lang_secondary'] as $k) {
            $d[$k] = ($d[$k] ?? '') !== '' ? $d[$k] : (string) Settings::get($k);
        }
        // السنة الحالية لا تُمسح أبداً من هنا: حقل فارغ = إبقاء السنة الحالية كما هي
        $d['current_year_id'] = $d['current_year_id'] ?: (string) SchoolYear::currentId();
        if (!$err && (float) $d['term_w1'] + (float) $d['term_w2'] + (float) $d['term_w3'] <= 0) {
            $err['term_w1'] = __('la_somme_des_coefficients_des_trimestres');
        }
        if (!$err && $d['current_year_id'] && !SchoolYear::find((int) $d['current_year_id'])) {
            $err['current_year_id'] = __('annee_introuvable');
        }
        [$logo, $logoErr] = Upload::image($_FILES['logo'] ?? [], 'branding', 400, 'png');
        if ($logoErr) {
            $err['logo'] = $logoErr;
        }
        if ($err) {
            Upload::remove('branding', $logo);
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/settings');
        }
        \App\Core\DB::run('UPDATE schools SET stage = ?, name_fr = ?, phone = ? WHERE id = ?', [$stage, (string) $d['school_name_fr'], (string) $d['school_phone'], sid()]);
        foreach ($d as $k => $v) {
            Settings::set($k, (string) ($v ?? ''));
        }
        if ($logo) {
            Upload::remove('branding', (string) Settings::get('logo_file', ''));
            Settings::set('logo_file', $logo);
        }
        Audit::log('settings', 'settings');
        $this->flash('success', __('parametres_enregistres'));
        $this->redirect('/settings');
    }
}
