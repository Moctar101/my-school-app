<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Spreadsheet;
use App\Models\ClassRoom;
use App\Models\Importer;

/**
 * استيراد التلاميذ (المدير والمراقب) والموظفين (المدير) من Excel أو CSV:
 * تنزيل القالب ← رفع الملف ← معاينة الأخطاء والمكررين وربط الأقسام ← إدراج على دفعات.
 */
final class ImportController extends Controller
{
    private const TITLES = ['students' => 'import.title.students', 'employees' => 'import.title.employees'];
    private const BACK = ['students' => '/students', 'employees' => '/employees'];

    public function students(): void { $this->page('students'); }
    public function employees(): void { $this->page('employees'); }
    public function studentsTemplate(): void { $this->template('students'); }
    public function employeesTemplate(): void { $this->template('employees'); }
    public function studentsUpload(): void { $this->upload('students'); }
    public function employeesUpload(): void { $this->upload('employees'); }
    public function studentsMap(): void { $this->map('students'); }
    public function studentsRun(): void { $this->run('students'); }
    public function employeesRun(): void { $this->run('employees'); }

    private function url(string $kind): string
    {
        return self::BACK[$kind] . '/import';
    }

    private function job(string $kind): array
    {
        try {
            $job = Importer::load((string) ($_POST['t'] ?? $this->query('t', '')), $kind);
        } catch (\RuntimeException) {
            $job = null;
        }
        if (!$job) {
            $this->flash('warning', __('l_importation_a_expire_televersez_a'));
            $this->redirect($this->url($kind));
        }
        return $job;
    }

    private function page(string $kind): void
    {
        $job = $this->query('t') ? $this->job($kind) : null;
        $classes = $kind === 'students' ? ClassRoom::forYear() : [];
        $this->view('import/index', [
            'pageTitle' => __(self::TITLES[$kind]), 'kind' => $kind, 'job' => $job, 'base' => $this->url($kind), 'back' => self::BACK[$kind],
            'summary' => $job ? Importer::summary($job) : null, 'classes' => $classes,
            'columns' => Importer::columns($kind), 'xlsx' => Spreadsheet::xlsxAvailable(),
        ]);
    }

    private function template(string $kind): void
    {
        $rows = Importer::templateRows($kind);
        $name = $kind === 'students' ? 'qalib-talamidh' : 'qalib-muwazzafin';
        if ($this->query('format') === 'xlsx' && Spreadsheet::xlsxAvailable()) {
            $keys = array_keys(Importer::COLUMNS[$kind]);
            $lists = [];
            $extra = [];
            if ($kind === 'students') {
                $lists[array_search('gender', $keys, true)] = [__('masculin'), __('feminin')];
                $lists[array_search('guardian_relation', $keys, true)] = [__('pere'), __('mere'), __('frere'), __('oncle_paternel'), __('oncle_maternel'), __('autre')];
                $lists[array_search('guardian2_relation', $keys, true)] = [__('pere'), __('mere'), __('frere'), __('oncle_paternel'), __('oncle_maternel'), __('autre')];
                $names = array_column(ClassRoom::forYear(), 'name');
                if ($names) {
                    // قائمة الأقسام في ورقة ثانية + قائمة منسدلة في عمود القسم
                    $extra[__('classes')] = array_merge([__('classes_existantes')], $names);
                    $lists[array_search('class', $keys, true)] = __('classes_a_2_a') . (count($names) + 1);
                }
            } else {
                $lists[array_search('role', $keys, true)] = [__('enseignant'), __('administratif'), __('comptable'), __('agent'), __('autres')];
                $lists[array_search('salary_type', $keys, true)] = [__('mensuel'), __('a_l_heure')];
            }
            Spreadsheet::downloadXlsx($name . '.xlsx', $rows, $lists, $extra);
        }
        Spreadsheet::downloadCsv($name . '.csv', $rows);
    }

    private function upload(string $kind): void
    {
        $f = $_FILES['file'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $this->flash('danger', ($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? __('le_fichier_depasse_la_taille_autorisee') : __('choisissez_un_fichier_excel_xlsx_ou'));
            $this->redirect($this->url($kind));
        }
        @set_time_limit(60);
        try {
            [$rows, $info] = Spreadsheet::read((string) $f['tmp_name'], (string) $f['name']);
            $job = Importer::analyze($kind, $rows, $info, (string) $f['name']);
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect($this->url($kind));
        }
        $this->redirect($this->url($kind), ['t' => $job['token']]);
    }

    /** ربط أسماء الأقسام غير المعروفة بأقسام موجودة (أو تجاهل أسطرها) */
    private function map(string $kind): void
    {
        $job = $this->job($kind);
        if ($job['state']['started']) {
            $this->redirect($this->url($kind), ['t' => $job['token']]);
        }
        $valid = array_map('intval', array_column(ClassRoom::forYear(), 'id'));
        $posted = is_array($_POST['map'] ?? null) ? $_POST['map'] : [];
        $i = 0;
        foreach (array_keys($job['classes']) as $name) {
            $v = $posted[$i++] ?? '';
            if ($v === 'skip') {
                $job['classes'][$name] = 0;
            } elseif (in_array((int) $v, $valid, true)) {
                $job['classes'][$name] = (int) $v;
            }
        }
        Importer::save($job);
        $this->flash('success', __('correspondance_des_classes_enregistree'));
        $this->redirect($this->url($kind), ['t' => $job['token']]);
    }

    /** دفعة واحدة (100 سطر). JavaScript يكرر الطلب حتى النهاية؛ وبدونه يعود المستخدم ليضغط «متابعة» */
    private function run(string $kind): void
    {
        $job = $this->job($kind);
        $ajax = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $sum = Importer::summary($job);
        if (!$job['state']['started'] && $sum['unmapped'] > 0) {
            $ajax ? $this->json(['error' => __('associez_d_abord_les_classes_inconnues')], 422) : $this->flash('danger', __('associez_d_abord_les_classes_inconnues'));
            $this->redirect($this->url($kind), ['t' => $job['token']]);
        }
        $p = $job['state']['finished'] ? ['finished' => true] + $job['state'] : Importer::runBatch($job);
        if ($p['finished'] && empty($job['state']['logged'])) {
            Audit::log('import', $kind === 'students' ? 'student' : 'employee', null,
                ['file' => $job['file'], 'inserted' => $job['state']['inserted'], 'skipped' => $job['state']['skipped']]);
            $job['state']['logged'] = true;
            Importer::save($job);
        }
        if ($ajax) {
            $this->json($p + ['url' => url($this->url($kind), ['t' => $job['token']])]);
        }
        $this->redirect($this->url($kind), ['t' => $job['token']]);
    }
}
