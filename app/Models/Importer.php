<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;

/**
 * استيراد التلاميذ والموظفين من Excel/CSV على ثلاث مراحل:
 *  1) analyze: قراءة الملف، مطابقة الأعمدة بعناوينها العربية، فحص كل سطر، كشف المكررين، ومطابقة أسماء الأقسام.
 *  2) معاينة: يرى المستخدم الأخطاء والمكررين ويربط الأقسام غير المعروفة بأقسام موجودة.
 *  3) run: إدراج على دفعات (BATCH سطر لكل طلب) حتى لا يتجاوز الطلب حدود وقت الاستضافة المجانية.
 * حالة كل عملية في ملف JSON داخل storage/cache/imports (لا جداول إضافية).
 */
final class Importer
{
    public const BATCH = 100;
    public const KINDS = ['students', 'employees'];

    /**
     * الأعمدة: المفتاح => [العنوان العربي، أسماء بديلة مقبولة، إجباري؟، مثال]  (i18n-data: أسماء أعمدة مقبولة في الملفات)
     * العنوان والمثال المعروضان بلغة الواجهة من columns()؛ والعنوان بالعربية والفرنسية مقبول دائماً.
     */
    public const COLUMNS = [
        'students' => [
            'full_name'          => ['الاسم الكامل', ['الاسم', 'اسم التلميذ', 'الاسم واللقب', 'اسم الطالب', 'الاسم الثلاثي'], true, 'مثال: أحمد ولد محمد'],
            'gender'             => ['الجنس', ['النوع'], true, 'ذكر'],
            'birth_date'         => ['تاريخ الميلاد', ['الميلاد', 'تاريخ الازدياد'], false, '2015-03-21'],
            'national_id'        => ['الرقم الوطني', ['nni', 'رقم التعريف', 'رقم التعريف الوطني'], false, ''],
            'school_number'      => ['الرقم المدرسي', ['رقم التسجيل', 'الرقم', 'رقم التلميذ'], false, ''],
            'class'              => ['القسم', ['الصف', 'القسم الدراسي', 'المستوى'], true, 'السنة الأولى أساسية'],
            'guardian_name'      => ['اسم ولي الأمر', ['ولي الأمر', 'الوكيل', 'اسم الوكيل', 'اسم الولي', 'اسم الأب'], false, 'محمد ولد أحمد'],
            'guardian_relation'  => ['صلة ولي الأمر', ['الصلة', 'صلة الولي', 'صلة القرابة'], false, 'الأب'],
            'guardian_phone'     => ['هاتف ولي الأمر', ['الهاتف', 'هاتف الوكيل', 'رقم الهاتف', 'هاتف الولي', 'هاتف الأب'], false, '46123456'],
            'guardian2_name'     => ['اسم ولي الأمر الثاني', ['اسم الأم', 'الولي الثاني'], false, ''],
            'guardian2_relation' => ['صلة ولي الأمر الثاني', ['صلة الولي الثاني'], false, ''],
            'guardian2_phone'    => ['هاتف ولي الأمر الثاني', ['هاتف الأم', 'هاتف الولي الثاني'], false, ''],
            'monthly_fee'        => ['الرسوم الشهرية الخاصة', ['الرسوم الخاصة', 'الرسوم الشهرية', 'الرسوم'], false, ''],
            'fee_note'           => ['سبب التخفيض أو الإعفاء', ['سبب التخفيض', 'سبب الإعفاء', 'ملاحظة الرسوم'], false, ''],
        ],
        'employees' => [
            'full_name'     => ['الاسم الكامل', ['الاسم', 'اسم الموظف', 'الاسم واللقب'], true, 'مثال: سيدي ولد الشيخ'],
            'phone'         => ['الهاتف', ['رقم الهاتف', 'الجوال'], false, '36123456'],
            'role'          => ['الوظيفة', ['المهنة', 'العمل', 'الدور'], true, 'أستاذ'],
            'level'         => ['المستوى', ['المرحلة'], false, 'إعدادي'],
            'specialty'     => ['التخصص', ['المادة', 'المواد'], false, 'الرياضيات'],
            'salary_type'   => ['نوع الراتب', ['طريقة الدفع'], false, 'شهري'],
            'salary_amount' => ['الراتب', ['المبلغ', 'الأجر', 'الراتب الشهري'], false, '25000'],
            'hire_date'     => ['تاريخ التوظيف', ['تاريخ التعيين', 'تاريخ البداية'], false, '2022-10-01'],
        ],
    ];

    private const GENDERS = ['ذكر' => 'male', 'ذ' => 'male', 'm' => 'male', 'male' => 'male', 'h' => 'male', 'homme' => 'male', 'garcon' => 'male', 'ولد' => 'male',
        'انثي' => 'female', 'انثى' => 'female', 'ا' => 'female', 'f' => 'female', 'female' => 'female', 'femme' => 'female', 'fille' => 'female', 'بنت' => 'female', 'masculin' => 'male', 'feminin' => 'female'];
    private const RELATIONS = ['الاب' => 'father', 'اب' => 'father', 'والد' => 'father', 'الوالد' => 'father', 'pere' => 'father',
        'الام' => 'mother', 'ام' => 'mother', 'الوالده' => 'mother', 'mere' => 'mother', 'الاخ' => 'brother', 'اخ' => 'brother', 'الاخت' => 'other',
        'العم' => 'uncle', 'الخال' => 'uncle', 'عم' => 'uncle', 'خال' => 'uncle', 'العم/الخال' => 'uncle', 'frere' => 'brother', 'oncle' => 'uncle', 'autre' => 'other'];
    private const ROLES = ['استاذ' => 'teacher', 'الاستاذ' => 'teacher', 'معلم' => 'teacher', 'مدرس' => 'teacher', 'استاذه' => 'teacher', 'معلمه' => 'teacher', 'teacher' => 'teacher', 'professeur' => 'teacher',
        'اداري' => 'admin', 'مدير' => 'admin', 'المدير' => 'admin', 'مراقب' => 'admin', 'سكرتير' => 'admin', 'admin' => 'admin',
        'محاسب' => 'accountant', 'accountant' => 'accountant', 'عامل' => 'staff', 'حارس' => 'staff', 'منظف' => 'staff', 'سائق' => 'staff', 'staff' => 'staff',
        'اخري' => 'other', 'اخرى' => 'other', 'other' => 'other',
        'enseignant' => 'teacher', 'administratif' => 'admin', 'comptable' => 'accountant', 'agent' => 'staff', 'autre' => 'other', 'autres' => 'other'];

    /** تطبيع نص عربي للمقارنة: بلا تشكيل ولا همزات ولا رموز، ة=ه، ى=ي */
    public static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}\x{200C}-\x{200F}*]/u', '', $s);
        $s = (string) preg_replace('/\(.*?\)/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', '\'' => ' ']); // i18n-data: تطبيع الحروف والأرقام العربية
        $s = (string) preg_replace('/[^\p{L}\p{N}\/]+/u', ' ', $s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    // ------------------------------------------------------------------ التخزين

    private static function dir(): string
    {
        $d = BASE_PATH . '/storage/cache/imports';
        if (!is_dir($d)) {
            @mkdir($d, 0775, true);
        }
        return $d;
    }

    private static function path(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{24}$/', $token)) {
            throw new \RuntimeException(__('imp.err.bad_job'));
        }
        return self::dir() . '/' . sid() . '-' . Auth::id() . '-' . $token . '.json';
    }

    /** العملية لصاحبها فقط (المدرسة + المستخدم في اسم الملف) */
    public static function load(string $token, string $kind): ?array
    {
        $f = self::path($token);
        if (!is_file($f)) {
            return null;
        }
        $job = json_decode((string) file_get_contents($f), true);
        return is_array($job) && ($job['kind'] ?? '') === $kind ? $job : null;
    }

    public static function save(array $job): void
    {
        file_put_contents(self::path($job['token']), json_encode($job, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private static function cleanup(): void
    {
        foreach (glob(self::dir() . '/*.json') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }

    // ------------------------------------------------------------------ القالب

    /** الأعمدة بلغة الواجهة: [العنوان، كل الأسماء المقبولة، إجباري؟، مثال] */
    public static function columns(string $kind): array
    {
        $out = [];
        foreach (self::COLUMNS[$kind] as $key => [$label, $aliases, $required, $example]) {
            $k = 'imp.' . $kind . '.' . $key;
            $ex = $example !== '' && preg_match('/\p{Arabic}/u', $example) ? __($k . '.ex') : $example;
            $out[$key] = [__($k), array_merge($aliases, [$label, \App\Core\Lang::get($k, [], 'fr')]), $required, $ex];
        }
        return $out;
    }

    public static function templateRows(string $kind): array
    {
        $cols = self::columns($kind);
        return [
            array_map(static fn($c) => $c[0] . ($c[2] ? ' *' : ''), array_values($cols)),
            array_map(static fn($c) => $c[3], array_values($cols)),
        ];
    }

    // ------------------------------------------------------------------ 1) التحليل

    /** يحلل الأسطر المقروءة ويحفظ العملية. يعيد العملية (token…) */
    public static function analyze(string $kind, array $rows, array $info, string $fileName): array
    {
        self::cleanup();
        // سطر العناوين: أول سطر غير فارغ
        while ($rows && !array_filter($rows[0], static fn($v) => $v !== '')) {
            array_shift($rows);
        }
        if (!$rows) {
            throw new \RuntimeException(__('imp.err.empty'));
        }
        $header = array_shift($rows);
        $map = self::mapHeader($kind, $header);
        $missing = [];
        foreach (self::columns($kind) as $key => [$label, , $required]) {
            if ($required && !isset($map[$key])) {
                $missing[] = '«' . $label . '»';
            }
        }
        if ($missing) {
            throw new \RuntimeException(__('imp.err.missing_cols', ['cols' => implode(', ', $missing)]));
        }

        $records = [];
        $line = 1;
        foreach ($rows as $r) {
            $line++;
            $raw = [];
            foreach ($map as $key => $i) {
                $raw[$key] = trim((string) ($r[$i] ?? ''));
            }
            if (!array_filter($raw, static fn($v) => $v !== '')) {
                continue;   // سطر فارغ
            }
            if (preg_match('/^(مثال|exemple)/iu', $raw['full_name'] ?? '')) { // i18n-data
                continue;   // سطر المثال في القالب
            }
            $records[] = ['line' => $line, 'raw' => $raw] + ($kind === 'students' ? self::checkStudent($raw) : self::checkEmployee($raw));
        }
        if (!$records) {
            throw new \RuntimeException(__('imp.err.no_rows'));
        }
        if (count($records) > \App\Core\Spreadsheet::MAX_ROWS) {
            throw new \RuntimeException(__('imp.err.too_many', ['n' => \App\Core\Spreadsheet::MAX_ROWS]));
        }
        $kind === 'students' ? self::duplicatesStudents($records) : self::duplicatesEmployees($records);

        $job = [
            'token' => bin2hex(random_bytes(12)), 'kind' => $kind, 'file' => mb_substr($fileName, 0, 80),
            'format' => $info['format'], 'encoding' => $info['encoding'], 'created' => date('Y-m-d H:i:s'),
            'columns' => array_keys($map), 'records' => $records, 'classes' => [],
            'state' => ['done' => 0, 'inserted' => 0, 'skipped' => 0, 'failed' => [], 'finished' => false, 'started' => false],
        ];
        if ($kind === 'students') {
            $job['classes'] = self::matchClasses(array_column(array_column($records, 'd'), 'class'));
        }
        self::save($job);
        return $job;
    }

    private static function mapHeader(string $kind, array $header): array
    {
        $map = [];
        foreach ($header as $i => $h) {
            $n = self::norm((string) $h);
            if ($n === '') {
                continue;
            }
            foreach (self::columns($kind) as $key => [$label, $aliases]) {
                if (isset($map[$key])) {
                    continue;
                }
                foreach (array_merge([$label], $aliases, [$key]) as $cand) {
                    if (self::norm($cand) === $n) {
                        $map[$key] = $i;
                        continue 3;
                    }
                }
            }
        }
        return $map;
    }

    /** تاريخ بصيغ شائعة: 2015-03-21، 21/03/2015، 21-3-2015، رقم تسلسلي من Excel */
    public static function date(string $v): ?string
    {
        $v = trim(strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])); // i18n-data: تطبيع الحروف والأرقام العربية
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{5}(\.\d+)?$/', $v) && (int) $v > 7000 && (int) $v < 80000) {
            return date('Y-m-d', (int) round(((int) $v - 25569) * 86400));   // تاريخ Excel
        }
        if (preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})#', $v, $m)) {
            $d = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        } elseif (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $v, $m)) {
            $d = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        } else {
            return 'invalid';
        }
        return Validator::isDate($d) ? $d : 'invalid';
    }

    private static function digits(string $v): string
    {
        $v = strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']); // i18n-data: تطبيع الحروف والأرقام العربية
        return (string) preg_replace('/[\s\-.]/', '', $v);
    }

    /** يعيد ['d' => القيم المحوّلة، 'err' => [...]] */
    private static function checkStudent(array $raw): array
    {
        $err = [];
        $d = [];
        $g = self::norm($raw['gender'] ?? '');
        $d['gender'] = self::GENDERS[$g] ?? null;
        if ($d['gender'] === null) {
            $err[] = __('imp.err.gender');
        }
        $bd = self::date($raw['birth_date'] ?? '');
        if ($bd === 'invalid') {
            $err[] = __('imp.err.birth_date');
            $bd = null;
        } elseif ($bd !== null && $bd > date('Y-m-d')) {
            $err[] = __('imp.err.birth_future');
        }
        $d['birth_date'] = $bd;
        foreach (['guardian_relation', 'guardian2_relation'] as $k) {
            $rel = self::norm($raw[$k] ?? '');
            $d[$k] = $rel === '' ? null : (self::RELATIONS[$rel] ?? 'other');
        }
        $input = [
            'full_name' => preg_replace('/\s+/u', ' ', $raw['full_name'] ?? ''), 'national_id' => self::digits($raw['national_id'] ?? ''),
            'school_number' => self::digits($raw['school_number'] ?? ''), 'guardian_name' => $raw['guardian_name'] ?? '',
            'guardian_phone' => self::digits($raw['guardian_phone'] ?? ''), 'guardian2_name' => $raw['guardian2_name'] ?? '',
            'guardian2_phone' => self::digits($raw['guardian2_phone'] ?? ''), 'monthly_fee' => self::digits($raw['monthly_fee'] ?? ''),
            'fee_note' => $raw['fee_note'] ?? '',
        ];
        [$v, $e] = Validator::make($input, [
            'full_name' => 'required|string|min:3|max:150', 'national_id' => 'nullable|digits:10', 'school_number' => 'nullable|digits_between:1,12',
            'guardian_name' => 'nullable|string|max:150', 'guardian_phone' => 'nullable|phone', 'guardian2_name' => 'nullable|string|max:150',
            'guardian2_phone' => 'nullable|phone', 'monthly_fee' => 'nullable|numeric|min:0|max:10000000', 'fee_note' => 'nullable|string|max:100',
        ]);
        $d += $v;
        $d['class'] = trim((string) ($raw['class'] ?? ''));
        if ($d['class'] === '') {
            $e['class'] = __('imp.err.class_empty');
        }
        return ['d' => $d, 'err' => array_merge($err, array_values($e)), 'dup' => null];
    }

    private static function checkEmployee(array $raw): array
    {
        $err = [];
        $d = [];
        $role = self::norm($raw['role'] ?? '');
        $d['role'] = self::ROLES[$role] ?? null;
        if ($d['role'] === null) {
            $err[] = __('imp.err.role');
        }
        $st = self::norm($raw['salary_type'] ?? '');
        $d['salary_type'] = in_array($st, ['بالساعه', 'ساعه', 'ساعي', 'hourly', 'horaire', 'a l heure', 'heure'], true) /* i18n-data */ ? 'hourly' : 'monthly';
        $hd = self::date($raw['hire_date'] ?? '');
        if ($hd === 'invalid') {
            $err[] = __('imp.err.hire_date');
            $hd = null;
        }
        $d['hire_date'] = $hd;
        [$v, $e] = Validator::make([
            'full_name' => preg_replace('/\s+/u', ' ', $raw['full_name'] ?? ''), 'phone' => self::digits($raw['phone'] ?? ''),
            'level' => $raw['level'] ?? '', 'specialty' => $raw['specialty'] ?? '', 'salary_amount' => self::digits($raw['salary_amount'] ?? '') ?: '0',
        ], ['full_name' => 'required|string|min:3|max:150', 'phone' => 'nullable|phone', 'level' => 'nullable|string|max:50',
            'specialty' => 'nullable|string|max:100', 'salary_amount' => 'required|numeric|min:0|max:100000000']);
        $d += $v;
        if ($d['role'] !== 'teacher') {
            $d['level'] = $d['specialty'] = null;
        }
        return ['d' => $d, 'err' => array_merge($err, array_values($e)), 'dup' => null];
    }

    /** المكررون: نفس الرقم الوطني، أو نفس الاسم وتاريخ الميلاد — داخل الملف ومع التلاميذ الموجودين */
    private static function duplicatesStudents(array &$records): void
    {
        $byNid = $byNameDate = $byNumber = [];
        foreach (DB::all('SELECT id, full_name, birth_date, national_id, school_number FROM students WHERE school_id = ?', [sid()]) as $s) {
            $label = __('imp.dup.exists_num', ['name' => $s['full_name'], 'num' => $s['school_number']]);
            if ($s['national_id']) {
                $byNid[$s['national_id']] = $label;
            }
            if ($s['birth_date']) {
                $byNameDate[self::norm($s['full_name']) . '|' . $s['birth_date']] = $label;
            }
            $byNumber[(string) $s['school_number']] = __('imp.dup.number_used', ['name' => $s['full_name']]);
        }
        foreach ($records as &$r) {
            $d = $r['d'];
            if ($r['err']) {
                continue;
            }
            $nd = $d['birth_date'] ? self::norm((string) $d['full_name']) . '|' . $d['birth_date'] : null;
            $hit = ($d['national_id'] && isset($byNid[$d['national_id']])) ? $byNid[$d['national_id']] : ($nd && isset($byNameDate[$nd]) ? $byNameDate[$nd] : null);
            if ($hit !== null) {
                $r['dup'] = $hit;
                continue;
            }
            if ($d['school_number'] && isset($byNumber[(string) $d['school_number']])) {
                $r['err'][] = $byNumber[(string) $d['school_number']];
                continue;
            }
            $self = __('imp.dup.in_file', ['line' => $r['line']]);
            if ($d['national_id']) {
                $byNid[$d['national_id']] = $self;
            }
            if ($nd) {
                $byNameDate[$nd] = $self;
            }
            if ($d['school_number']) {
                $byNumber[(string) $d['school_number']] = __('imp.dup.number_in_file', ['line' => $r['line']]);
            }
        }
    }

    /** موظف مكرر: نفس الاسم ونفس الهاتف (أو نفس الاسم إن غاب الهاتف) */
    private static function duplicatesEmployees(array &$records): void
    {
        $seen = [];
        foreach (DB::all('SELECT full_name, phone FROM employees WHERE school_id = ?', [sid()]) as $e) {
            $seen[self::norm($e['full_name']) . '|' . $e['phone']] = __('imp.dup.exists', ['name' => $e['full_name']]);
            $seen[self::norm($e['full_name']) . '|*'] = __('imp.dup.exists', ['name' => $e['full_name']]);
        }
        foreach ($records as &$r) {
            if ($r['err']) {
                continue;
            }
            $n = self::norm((string) $r['d']['full_name']);
            $k = $n . '|' . ($r['d']['phone'] ?? '');
            $hit = $seen[$k] ?? (empty($r['d']['phone']) ? ($seen[$n . '|*'] ?? null) : null);
            if ($hit !== null) {
                $r['dup'] = $hit;
                continue;
            }
            $seen[$k] = $seen[$n . '|*'] = __('imp.dup.in_file', ['line' => $r['line']]);
        }
    }

    /** مطابقة أسماء الأقسام في الملف بأقسام السنة الحالية: الاسم => class_id أو null */
    public static function matchClasses(array $names): array
    {
        $classes = ClassRoom::forYear();
        $byName = $byLevel = [];
        foreach ($classes as $c) {
            foreach ([$c['name'], Curriculum::LEVELS[$c['level_code']] ?? '', Curriculum::LEVELS_FR[$c['level_code']] ?? '', Curriculum::SHORT[$c['level_code']] ?? '', $c['level_code']] as $alias) {
                if ($alias !== '' && $alias !== null) {
                    $byName[self::norm((string) $alias)][] = (int) $c['id'];
                }
            }
            $byLevel[(string) $c['level_code']][] = (int) $c['id'];
        }
        $out = [];
        foreach (array_unique($names) as $n) {
            if ($n === '' || array_key_exists($n, $out)) {
                continue;
            }
            $ids = array_values(array_unique($byName[self::norm($n)] ?? []));
            if (count($ids) !== 1 && ($lv = Curriculum::guessLevel($n)) && count($byLevel[$lv] ?? []) === 1) {
                $ids = $byLevel[$lv];
            }
            $out[$n] = count($ids) === 1 ? $ids[0] : null;   // غامض أو غير معروف ⇒ يختاره المستخدم
        }
        return $out;
    }

    // ------------------------------------------------------------------ 2) الملخص

    /** حالة كل سطر: ready | error | dup | unmapped | skipped_class */
    public static function status(array $job, array $r): string
    {
        if ($r['err']) {
            return 'error';
        }
        if ($r['dup']) {
            return 'dup';
        }
        if ($job['kind'] === 'students') {
            $c = $job['classes'][$r['d']['class']] ?? null;
            if ($c === null) {
                return 'unmapped';
            }
            if ($c === 0) {
                return 'skipped_class';
            }
        }
        return 'ready';
    }

    public static function summary(array $job): array
    {
        $s = ['total' => count($job['records']), 'ready' => 0, 'error' => 0, 'dup' => 0, 'unmapped' => 0, 'skipped_class' => 0];
        foreach ($job['records'] as $r) {
            $s[self::status($job, $r)]++;
        }
        return $s;
    }

    // ------------------------------------------------------------------ 3) التنفيذ على دفعات

    /** ينفّذ الدفعة التالية ويحفظ التقدم. يعيد حالة التقدم */
    public static function runBatch(array &$job): array
    {
        $st = &$job['state'];
        $st['started'] = true;
        $slice = array_slice($job['records'], $st['done'], self::BATCH, true);
        $classes = [];
        foreach (ClassRoom::forYear() as $c) {
            $classes[(int) $c['id']] = $c;
        }
        $nextNumber = $job['kind'] === 'students' ? Student::nextSchoolNumber() : 0;
        DB::transaction(static function () use (&$job, &$st, $slice, $classes, &$nextNumber) {
            foreach ($slice as $r) {
                $st['done']++;
                if (self::status($job, $r) !== 'ready') {
                    $st['skipped']++;
                    continue;
                }
                $d = $r['d'];
                try {
                    if ($job['kind'] === 'students') {
                        $class = $classes[(int) $job['classes'][$d['class']]] ?? null;
                        if (!$class) {
                            throw new \RuntimeException(__('imp.err.class_gone'));
                        }
                        $num = $d['school_number'] ?: $nextNumber++;
                        $stu = DB::insert('students', [
                            'full_name' => $d['full_name'], 'gender' => $d['gender'], 'birth_date' => $d['birth_date'],
                            'national_id' => $d['national_id'] ?: null, 'school_number' => $num,
                            'guardian_name' => $d['guardian_name'] ?: null, 'guardian_relation' => $d['guardian_relation'],
                            'guardian_phone' => $d['guardian_phone'] ?: null, 'guardian2_name' => $d['guardian2_name'] ?: null,
                            'guardian2_relation' => $d['guardian2_relation'], 'guardian2_phone' => $d['guardian2_phone'] ?: null,
                            'primary_guardian' => empty($d['guardian_phone']) && !empty($d['guardian2_phone']) ? 2 : 1,
                            'registration_date' => date('Y-m-d'), 'created_by' => Auth::id(),
                        ]);
                        // الرسوم الخاصة يحددها المدير فقط (كما في نموذج التلميذ)
                        $fee = can([Auth::ADMIN]) ? $d['monthly_fee'] : null;
                        $d['fee_note'] = can([Auth::ADMIN]) ? $d['fee_note'] : null;
                        Student::enroll($stu, $class, ['monthly_fee' => $fee === null || $fee === '' ? null : $fee, 'fee_note' => $d['fee_note'] ?: null]);
                    } else {
                        DB::insert('employees', [
                            'full_name' => $d['full_name'], 'phone' => $d['phone'] ?: null, 'role' => $d['role'], 'level' => $d['level'] ?: null,
                            'specialty' => $d['specialty'] ?: null, 'salary_type' => $d['salary_type'], 'salary_amount' => $d['salary_amount'],
                            'hire_date' => $d['hire_date'], 'created_by' => Auth::id(),
                        ]);
                    }
                    $st['inserted']++;
                } catch (\Throwable $e) {
                    // مثلاً: رقم وطني أُضيف لتلميذ آخر منذ المعاينة. السطر يُتخطى ويُذكر في النتيجة.
                    $st['skipped']++;
                    $st['failed'][] = ['line' => $r['line'], 'name' => $d['full_name'],
                        'why' => $e instanceof \PDOException ? __('imp.err.conflict') : $e->getMessage()];
                }
            }
        });
        $st['finished'] = $st['done'] >= count($job['records']);
        self::save($job);
        return ['done' => $st['done'], 'total' => count($job['records']), 'inserted' => $st['inserted'],
            'skipped' => $st['skipped'], 'finished' => $st['finished']];
    }
}
