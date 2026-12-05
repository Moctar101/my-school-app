<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Settings;

/**
 * النسخة الاحتياطية لمدرسة واحدة.
 *
 * التنزيل (المدير): ملف ZIP واحد = data.json (كل جداول School::DATA_TABLES لهذه المدرسة فقط)
 * + الصور (التلاميذ والشعار). دون ZipArchive: data.json.gz بلا صور.
 *
 * الاسترجاع (مالك المنصة فقط): رفع ← معاينة ← تأكيد بكتابة رمز المدرسة. داخل معاملة واحدة:
 * حذف بيانات المدرسة ثم إدراج الأسطر بالترتيب العكسي لـ DATA_TABLES بمعرّفاتها الأصلية.
 * لا يلمس أي مدرسة أخرى: النسخة يجب أن تكون لنفس المدرسة، وكل سطر لنفس المدرسة،
 * وأي معرّف يملكه سطر مدرسة أخرى يوقف العملية قبل أي تغيير.
 */
final class Backup
{
    public const FORMAT = 'madrasa-school-backup';
    public const VERSION = 1;
    private const FILE_RE = '/^[a-f0-9]{16,64}\.(jpe?g|png|webp|gif)$/';
    private const MAX_UPLOAD = 40 * 1024 * 1024;

    /** بيانات المدرسة كمصفوفة قابلة للتحويل إلى JSON */
    public static function export(int $schoolId): array
    {
        $school = DB::one('SELECT id, code, name FROM schools WHERE id = ?', [$schoolId]);
        $tables = [];
        foreach (School::DATA_TABLES as $t) {
            $order = in_array('id', self::columns($t), true) ? ' ORDER BY id' : '';
            $tables[$t] = DB::all("SELECT * FROM `$t` WHERE school_id = ?$order", [$schoolId]);
        }
        return [
            'format' => self::FORMAT, 'version' => self::VERSION, 'created_at' => date('Y-m-d H:i:s'),
            'school' => ['id' => (int) $school['id'], 'code' => $school['code'], 'name' => $school['name']],
            'counts' => array_map('count', $tables), 'tables' => $tables,
        ];
    }

    /** الملفات المرفوعة التي تشير إليها البيانات: [مجلد/اسم => مسار] */
    public static function files(array $data): array
    {
        $out = [];
        foreach ($data['tables']['students'] ?? [] as $s) {
            $n = (string) ($s['photo'] ?? '');
            if (preg_match(self::FILE_RE, $n) && is_file($p = BASE_PATH . '/storage/uploads/students/' . $n)) {
                $out['students/' . $n] = $p;
            }
        }
        foreach ($data['tables']['settings'] ?? [] as $s) {
            $n = (string) ($s['setting_value'] ?? '');
            if ($s['setting_key'] === 'logo_file' && preg_match(self::FILE_RE, $n) && is_file($p = BASE_PATH . '/storage/uploads/branding/' . $n)) {
                $out['branding/' . $n] = $p;
            }
        }
        return $out;
    }

    /**
     * يكتب ملف النسخة في مسار مؤقت ويعيد [المسار، اسم التنزيل، نوع المحتوى].
     * @return array{0:string,1:string,2:string}
     */
    public static function build(int $schoolId): array
    {
        $data = self::export($schoolId);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        $dir = BASE_PATH . '/storage/cache/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $base = 'backup-' . preg_replace('/[^a-z0-9\-]/', '', (string) $data['school']['code']) . '-' . date('Y-m-d');
        if (\App\Core\Spreadsheet::zip()) {
            $tmp = $dir . '/' . bin2hex(random_bytes(8)) . '.zip';
            $zip = new \ZipArchive();
            $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('data.json', $json);
            foreach (self::files($data) as $name => $path) {
                $zip->addFile($path, 'files/' . $name);
                $zip->setCompressionName('files/' . $name, \ZipArchive::CM_STORE);   // الصور مضغوطة أصلاً
            }
            $zip->close();
            return [$tmp, $base . '.zip', 'application/zip'];
        }
        $tmp = $dir . '/' . bin2hex(random_bytes(8)) . '.json.gz';
        file_put_contents($tmp, gzencode($json, 6));
        return [$tmp, $base . '.json.gz', 'application/gzip'];
    }

    /**
     * قراءة ملف نسخة مرفوع والتحقق منه (دون أي تغيير في القاعدة).
     * @return array{data:array,files:array<string,string>}
     */
    public static function read(string $path): array
    {
        if (!is_file($path) || filesize($path) > self::MAX_UPLOAD) {
            throw new \RuntimeException(__('fichier_introuvable_ou_depassant') . (self::MAX_UPLOAD >> 20) . __('mo'));
        }
        $head = (string) file_get_contents($path, false, null, 0, 4);
        $files = [];
        if (str_starts_with($head, "PK\x03\x04")) {
            if (!\App\Core\Spreadsheet::zip()) {
                throw new \RuntimeException(__('le_serveur_ne_prend_pas_en'));
            }
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                throw new \RuntimeException(__('fichier_zip_endommage'));
            }
            $st = $zip->statName('data.json');
            if (!$st || $st['size'] > 200 * 1024 * 1024) {
                throw new \RuntimeException(__('le_fichier_ne_contient_pas_de'));
            }
            $json = (string) $zip->getFromName('data.json');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = (string) $zip->getNameIndex($i);
                if (preg_match('#^files/(students|branding)/([^/]+)$#', $n, $m) && preg_match(self::FILE_RE, $m[2])) {
                    $s = $zip->statIndex($i);
                    if ($s && $s['size'] <= 10 * 1024 * 1024) {
                        $files[$m[1] . '/' . $m[2]] = (string) $zip->getFromIndex($i);
                    }
                }
            }
            $zip->close();
        } elseif (str_starts_with($head, "\x1f\x8b")) {
            $json = (string) @gzdecode((string) file_get_contents($path), 200 * 1024 * 1024);
        } else {
            $json = (string) file_get_contents($path);
        }
        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException(__('fichier_de_sauvegarde_illisible_json_inv'));
        }
        if (!is_array($data) || ($data['format'] ?? '') !== self::FORMAT || !is_array($data['tables'] ?? null) || !isset($data['school']['id'])) {
            throw new \RuntimeException(__('ce_n_est_pas_une_sauvegarde'));
        }
        if ((int) ($data['version'] ?? 0) > self::VERSION) {
            throw new \RuntimeException(__('la_sauvegarde_provient_d_une_version'));
        }
        return ['data' => $data, 'files' => $files];
    }

    /**
     * فحص ما قبل الاسترجاع إلى مدرسة: يعيد قائمة المشاكل (فارغة = جاهز) والأعداد.
     * @return array{problems:list<string>,counts:array<string,int>}
     */
    public static function check(array $data, int $targetId): array
    {
        $problems = [];
        $src = (int) $data['school']['id'];
        if ($src !== $targetId) {
            $problems[] = __('sauvegarde_d_un_autre_etablissement') . ($data['school']['name'] ?? '?') . __('code') . ($data['school']['code'] ?? '?') . __('elle_ne_peut_etre_restauree_que');
        }
        $counts = [];
        foreach ($data['tables'] as $t => $rows) {
            if (!in_array($t, School::DATA_TABLES, true)) {
                $problems[] = __('bk.unknown_table', ['t' => $t]);
                continue;
            }
            if (!is_array($rows)) {
                $problems[] = __('bk.corrupt_table', ['t' => $t]);
                continue;
            }
            $counts[$t] = count($rows);
            $ids = [];
            foreach ($rows as $r) {
                if (!is_array($r) || (int) ($r['school_id'] ?? 0) !== $src) {
                    $problems[] = __('bk.foreign_row', ['t' => $t]);
                    break;
                }
                if (isset($r['id'])) {
                    $ids[] = (int) $r['id'];
                }
            }
            // معرّف يملكه سطر مدرسة أخرى ⇒ توقف (لا نلمس بيانات غيرنا)
            foreach (array_chunk($ids, 500) as $chunk) {
                $n = (int) DB::value("SELECT COUNT(*) FROM `$t` WHERE id IN (" . DB::placeholders($chunk) . ') AND (school_id IS NULL OR school_id <> ?)', [...$chunk, $targetId]);
                if ($n > 0) {
                    $problems[] = __('bk.ids_taken', ['n' => $n, 't' => $t]);
                    break;
                }
            }
        }
        foreach (School::DATA_TABLES as $t) {
            if (!array_key_exists($t, $data['tables']) && !in_array($t, School::LATER_TABLES, true)) {
                $problems[] = __('bk.missing_table', ['t' => $t]);
            }
        }
        if (!array_filter($data['tables']['users'] ?? [], static fn($u) => (int) ($u['role_id'] ?? 0) === 1 && (int) ($u['is_active'] ?? 0) === 1)) {
            $problems[] = __('la_sauvegarde_ne_contient_aucun_compte');
        }
        return ['problems' => array_values(array_unique($problems)), 'counts' => $counts];
    }

    /** الاسترجاع الفعلي: حذف بيانات المدرسة ثم الإدراج. معاملة واحدة: أي خطأ ⇒ لا تغيير */
    public static function restore(array $data, array $files, int $targetId): array
    {
        $chk = self::check($data, $targetId);
        if ($chk['problems']) {
            throw new \RuntimeException(implode("\n", $chk['problems']));
        }
        // مراجع المستخدمين: ما لا يوجد في النسخة ولا بين حسابات المالك يصبح NULL
        $userIds = array_map(static fn($u) => (int) $u['id'], $data['tables']['users']);
        $userIds = array_merge($userIds, array_map('intval', array_column(DB::all('SELECT id FROM users WHERE school_id IS NULL'), 'id')));
        $userRefs = [];
        foreach (DB::all(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'users' AND REFERENCED_COLUMN_NAME = 'id'"
        ) as $r) {
            $userRefs[$r['t']][] = $r['c'];
        }
        $inserted = [];
        DB::transaction(static function () use ($data, $targetId, $userIds, $userRefs, &$inserted) {
            School::wipe($targetId);
            foreach (array_reverse(School::DATA_TABLES) as $t) {
                $rows = $data['tables'][$t] ?? [];   // جدول أحدث من النسخة ⇒ فارغ
                $cols = self::columns($t);
                $inserted[$t] = 0;
                if (!$rows) {
                    continue;
                }
                $use = array_values(array_intersect($cols, array_keys($rows[0])));
                if (!in_array('school_id', $use, true)) {
                    $use[] = 'school_id';
                }
                $marks = '(' . implode(',', array_fill(0, count($use), '?')) . ')';
                foreach (array_chunk($rows, 200) as $chunk) {
                    $params = [];
                    foreach ($chunk as $r) {
                        foreach ($userRefs[$t] ?? [] as $c) {
                            if (isset($r[$c]) && !in_array((int) $r[$c], $userIds, true)) {
                                $r[$c] = null;
                            }
                        }
                        if ($t === 'attendance_students' && isset($r['period'])) {
                            $r['period'] = period_code((string) $r['period']); // نسخة أقدم من الإصدار 12
                        }
                        foreach ($use as $c) {
                            $params[] = $c === 'school_id' ? $targetId : ($r[$c] ?? null);
                        }
                    }
                    DB::run("INSERT INTO `$t` (`" . implode('`,`', $use) . '`) VALUES ' . implode(',', array_fill(0, count($chunk), $marks)), $params);
                    $inserted[$t] += count($chunk);
                }
            }
        });
        // الملفات بعد نجاح المعاملة: نكتب فقط ما تشير إليه البيانات
        $wanted = [];
        foreach ($data['tables']['students'] as $s) {
            $wanted['students/' . ($s['photo'] ?? '')] = true;
        }
        foreach ($data['tables']['settings'] as $s) {
            if ($s['setting_key'] === 'logo_file') {
                $wanted['branding/' . $s['setting_value']] = true;
            }
        }
        $written = 0;
        foreach ($files as $name => $bytes) {
            if (isset($wanted[$name])) {
                [$dir, $file] = explode('/', $name, 2);
                $path = BASE_PATH . '/storage/uploads/' . $dir;
                if (!is_dir($path)) {
                    @mkdir($path, 0775, true);
                }
                if (!is_file("$path/$file") && file_put_contents("$path/$file", $bytes) !== false) {
                    $written++;
                }
            }
        }
        Settings::flush();
        return ['tables' => $inserted, 'files' => $written];
    }

    /** أعمدة جدول فعلية (قائمة بيضاء لأسماء الأعمدة القادمة من الملف) */
    private static function columns(string $table): array
    {
        static $cache = [];
        return $cache[$table] ??= array_column(DB::all("SHOW COLUMNS FROM `$table`"), 'Field');
    }

    /** مجلد الملفات المؤقتة للاسترجاع */
    public static function tmpDir(): string
    {
        $dir = BASE_PATH . '/storage/cache/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        // تنظيف ما مضى عليه أكثر من ساعتين
        foreach (glob($dir . '/*') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - 7200) {
                @unlink($f);
            }
        }
        return $dir;
    }
}
