<?php
declare(strict_types=1);

namespace App\Core;

/**
 * قراءة وكتابة جداول بسيطة بلا مكتبات خارجية:
 *  - CSV: كشف الترميز (UTF-8 أو Windows-1256 من Excel العربي القديم) والفاصل (, ; Tab).
 *  - XLSX: قارئ وكاتب أدنى عبر ZipArchive (الورقة الأولى فقط، النصوص والأرقام).
 *    إن لم تتوفر ZipArchive على الخادم تبقى CSV وحدها متاحة (Spreadsheet::xlsxAvailable()).
 */
final class Spreadsheet
{
    public const MAX_BYTES = 3 * 1024 * 1024;
    public const MAX_ROWS = 3000;
    /** أقصى حجم بعد فك ضغط أي جزء من XLSX (حماية من «قنبلة الضغط») */
    private const MAX_XML = 40 * 1024 * 1024;

    /** Windows-1256 ← Unicode للبايتات 0x80-0xFF (احتياطي إن لم تتوفر iconv) */
    private const CP1256 = [
        0x20AC, 0x067E, 0x201A, 0x0192, 0x201E, 0x2026, 0x2020, 0x2021, 0x02C6, 0x2030, 0x0679, 0x2039, 0x0152, 0x0686, 0x0698, 0x0688,
        0x06AF, 0x2018, 0x2019, 0x201C, 0x201D, 0x2022, 0x2013, 0x2014, 0x06A9, 0x2122, 0x0691, 0x203A, 0x0153, 0x200C, 0x200D, 0x06BA,
        0x00A0, 0x060C, 0x00A2, 0x00A3, 0x00A4, 0x00A5, 0x00A6, 0x00A7, 0x00A8, 0x00A9, 0x06BE, 0x00AB, 0x00AC, 0x00AD, 0x00AE, 0x00AF,
        0x00B0, 0x00B1, 0x00B2, 0x00B3, 0x00B4, 0x00B5, 0x00B6, 0x00B7, 0x00B8, 0x00B9, 0x061B, 0x00BB, 0x00BC, 0x00BD, 0x00BE, 0x061F,
        0x06C1, 0x0621, 0x0622, 0x0623, 0x0624, 0x0625, 0x0626, 0x0627, 0x0628, 0x0629, 0x062A, 0x062B, 0x062C, 0x062D, 0x062E, 0x062F,
        0x0630, 0x0631, 0x0632, 0x0633, 0x0634, 0x0635, 0x0636, 0x00D7, 0x0637, 0x0638, 0x0639, 0x063A, 0x0640, 0x0641, 0x0642, 0x0643,
        0x00E0, 0x0644, 0x00E2, 0x0645, 0x0646, 0x0647, 0x0648, 0x00E7, 0x00E8, 0x00E9, 0x00EA, 0x00EB, 0x0649, 0x064A, 0x00EE, 0x00EF,
        0x064B, 0x064C, 0x064D, 0x064E, 0x00F4, 0x064F, 0x0650, 0x00F7, 0x0651, 0x00F9, 0x0652, 0x00FB, 0x00FC, 0x200E, 0x200F, 0x06D2,
    ];

    public static function xlsxAvailable(): bool
    {
        return self::zip();
    }

    /**
     * ZipArchive متوفر؟ (بعض الاستضافات المجانية بلا امتداد zip).
     * خادم الاختبار وحده (tests/router.php) يستطيع محاكاة غيابه بالثابت TEST_NO_ZIP.
     */
    public static function zip(): bool
    {
        return class_exists(\ZipArchive::class) && !defined('TEST_NO_ZIP');
    }

    /**
     * قراءة ملف مرفوع. يعيد [rows, info] حيث info = ['format' => csv|xlsx, 'encoding' => …]
     * @throws \RuntimeException برسالة عربية واضحة
     */
    public static function read(string $path, string $originalName): array
    {
        $size = (int) @filesize($path);
        if ($size <= 0) {
            throw new \RuntimeException('الملف فارغ.');
        }
        if ($size > self::MAX_BYTES) {
            throw new \RuntimeException('حجم الملف أكبر من 3 ميغابايت. قسّمه إلى ملفين.');
        }
        $head = (string) file_get_contents($path, false, null, 0, 4);
        $isZip = str_starts_with($head, "PK\x03\x04");
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($isZip || $ext === 'xlsx') {
            if (!$isZip) {
                throw new \RuntimeException('الملف ليس Excel صالحاً (xlsx).');
            }
            if (!self::xlsxAvailable()) {
                throw new \RuntimeException('ملفات Excel غير مدعومة على هذا الخادم. احفظ الملف بصيغة CSV ثم ارفعه.');
            }
            return [self::readXlsx($path), ['format' => 'xlsx', 'encoding' => 'UTF-8']];
        }
        if ($ext === 'xls' || str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            throw new \RuntimeException('صيغة Excel القديمة (xls) غير مدعومة: احفظ الملف بصيغة xlsx أو CSV.');
        }
        [$text, $enc] = self::toUtf8((string) file_get_contents($path));
        return [self::parseCsv($text), ['format' => 'csv', 'encoding' => $enc]];
    }

    /** @return array{0:string,1:string} [النص بـ UTF-8، الترميز المكتشف] */
    public static function toUtf8(string $s): array
    {
        if (str_starts_with($s, "\xEF\xBB\xBF")) {
            return [substr($s, 3), 'UTF-8'];
        }
        if (str_starts_with($s, "\xFF\xFE") || str_starts_with($s, "\xFE\xFF")) {
            return [(string) mb_convert_encoding(substr($s, 2), 'UTF-8', str_starts_with($s, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE'), 'UTF-16'];
        }
        if (mb_check_encoding($s, 'UTF-8')) {
            return [$s, 'UTF-8'];
        }
        // ليس UTF-8 ⇒ Excel العربي على Windows يحفظ CSV بترميز Windows-1256
        $out = function_exists('iconv') ? @iconv('CP1256', 'UTF-8//IGNORE', $s) : false;
        if ($out === false || $out === '') {
            $out = '';
            $len = strlen($s);
            for ($i = 0; $i < $len; $i++) {
                $b = ord($s[$i]);
                $out .= $b < 0x80 ? $s[$i] : mb_chr(self::CP1256[$b - 0x80], 'UTF-8');
            }
        }
        return [$out, 'Windows-1256'];
    }

    public static function parseCsv(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $first = strtok($text, "\n") ?: '';
        $delims = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($delims);
        $d = (string) array_key_first($delims);
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $d, '"', '')) !== false) {
            if (count($rows) > self::MAX_ROWS + 1) {
                throw new \RuntimeException('الملف يحتوي أكثر من ' . self::MAX_ROWS . ' سطر. قسّمه إلى عدة ملفات.');
            }
            $rows[] = array_map(static fn($v) => trim((string) $v), $r);
        }
        fclose($fh);
        return $rows;
    }

    /** الورقة الأولى من XLSX كمصفوفة أسطر (القيم نصوص) */
    public static function readXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('تعذّر فتح ملف Excel. احفظه من جديد أو بصيغة CSV.');
        }
        try {
            $get = static function (string $name) use ($zip): ?string {
                $st = $zip->statName($name);
                if ($st === false) {
                    return null;
                }
                if ($st['size'] > self::MAX_XML) {
                    throw new \RuntimeException('ملف Excel كبير جداً بعد فك ضغطه.');
                }
                $s = $zip->getFromName($name);
                return $s === false ? null : $s;
            };
            $xml = static function (?string $s): ?\SimpleXMLElement {
                if ($s === null) {
                    return null;
                }
                $x = @simplexml_load_string($s, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
                return $x === false ? null : $x;
            };

            // الورقة الأولى حسب workbook.xml
            $sheetPath = 'xl/worksheets/sheet1.xml';
            $wb = $xml($get('xl/workbook.xml'));
            $rels = $xml($get('xl/_rels/workbook.xml.rels'));
            if ($wb && $rels && isset($wb->sheets->sheet[0])) {
                $rid = (string) $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                foreach ($rels->Relationship as $r) {
                    if ((string) $r['Id'] === $rid) {
                        $t = ltrim((string) $r['Target'], '/');
                        $sheetPath = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
                    }
                }
            }
            $shared = [];
            if ($ss = $xml($get('xl/sharedStrings.xml'))) {
                foreach ($ss->si as $si) {
                    $shared[] = self::siText($si);
                }
            }
            $sheet = $xml($get($sheetPath));
            if (!$sheet) {
                throw new \RuntimeException('ملف Excel لا يحتوي ورقة مقروءة.');
            }
            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                if (count($rows) > self::MAX_ROWS + 1) {
                    throw new \RuntimeException('الملف يحتوي أكثر من ' . self::MAX_ROWS . ' سطر. قسّمه إلى عدة ملفات.');
                }
                $out = [];
                $next = 0;
                foreach ($row->c as $c) {
                    $col = isset($c['r']) ? self::colIndex((string) $c['r']) : $next;
                    $type = (string) $c['t'];
                    $v = match ($type) {
                        's'         => $shared[(int) $c->v] ?? '',
                        'inlineStr' => self::siText($c->is),
                        'b'         => ((string) $c->v) === '1' ? '1' : '0',
                        default     => (string) $c->v,
                    };
                    if ($type === '' || $type === 'n') {
                        $v = self::cleanNumber($v);
                    }
                    for ($i = count($out); $i < $col; $i++) {
                        $out[$i] = '';
                    }
                    $out[$col] = trim($v);
                    $next = $col + 1;
                }
                $r = isset($row['r']) ? (int) $row['r'] - 1 : count($rows);
                for ($i = count($rows); $i < $r; $i++) {
                    $rows[$i] = [];   // أسطر فارغة بين الأسطر لتبقى أرقام الأسطر صحيحة
                }
                $rows[$r] = $out;
            }
            return array_values($rows);
        } finally {
            $zip->close();
        }
    }

    private static function siText(?\SimpleXMLElement $si): string
    {
        if ($si === null) {
            return '';
        }
        if (isset($si->t)) {
            return (string) $si->t;
        }
        $s = '';
        foreach ($si->r as $r) {
            $s .= (string) $r->t;
        }
        return $s;
    }

    /** «1234567890.0» أو «4.6E7» من Excel ← نص الرقم كما كُتب */
    private static function cleanNumber(string $v): string
    {
        if ($v === '' || !is_numeric($v)) {
            return $v;
        }
        $f = (float) $v;
        if (floor($f) === $f && abs($f) < 1e15) {
            return sprintf('%.0f', $f);
        }
        return rtrim(rtrim(sprintf('%.6F', $f), '0'), '.');
    }

    private static function colIndex(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d+/', '', strtoupper($ref))) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return max(0, $n - 1);
    }

    private static function colName(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    // ------------------------------------------------------------------ الكتابة

    /** تنزيل CSV بـ UTF-8 مع BOM (يفتح مباشرة في Excel بالعربية) */
    public static function downloadCsv(string $filename, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $r) {
            fputcsv($out, $r, ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /**
     * تنزيل XLSX: ورقة من اليمين إلى اليسار، السطر الأول عريض، كل الأعمدة نصية
     * (حتى لا يحوّل Excel الرقم الوطني إلى 1.23E+9)، وقوائم منسدلة اختيارية.
     * @param array<int,string[]> $lists رقم العمود => القيم المسموحة (قائمة منسدلة)
     * @param array<string,string[]> $extra أوراق إضافية: الاسم => قيم عمود واحد (مثل قائمة الأقسام)
     */
    public static function downloadXlsx(string $filename, array $rows, array $lists = [], array $extra = []): never
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $esc = static fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $sheets = ['البيانات' => $rows];
        foreach ($extra as $name => $vals) {
            $sheets[$name] = array_map(static fn($v) => [$v], $vals);
        }
        $n = count($sheets);
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wbSheets = $wbRels = '';
        for ($i = 1; $i <= $n; $i++) {
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets .= '<sheet name="' . $esc(array_keys($sheets)[$i - 1]) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
            $wbRels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $zip->addFromString('[Content_Types].xml', $ct . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wbSheets . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $wbRels . '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        // 0 = عادي، 1 = عريض بخلفية (العناوين)، 2 = نص (@)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE3F1EA"/></patternFill></fill></fills>'
            . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="3"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1" numFmtId="49" applyNumberFormat="1"/><xf numFmtId="49" applyNumberFormat="1"/></cellXfs></styleSheet>');
        $i = 0;
        foreach ($sheets as $name => $data) {
            $i++;
            $width = max(1, ...array_map('count', $data ?: [[1]]));
            $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetViews><sheetView rightToLeft="1" workbookViewId="0">' . ($i === 1 ? '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>' : '') . '</sheetView></sheetViews>'
                . '<cols><col min="1" max="' . $width . '" width="22" style="2" customWidth="1"/></cols><sheetData>';
            foreach (array_values($data) as $r => $cells) {
                $x .= '<row r="' . ($r + 1) . '">';
                foreach (array_values($cells) as $c => $v) {
                    $x .= '<c r="' . self::colName($c) . ($r + 1) . '" t="inlineStr" s="' . ($r === 0 && $i === 1 ? 1 : 2) . '"><is><t>' . $esc($v) . '</t></is></c>';
                }
                $x .= '</row>';
            }
            $x .= '</sheetData>';
            if ($i === 1 && $lists) {
                $x .= '<dataValidations count="' . count($lists) . '">';
                foreach ($lists as $col => $vals) {
                    $ref = self::colName($col) . '2:' . self::colName($col) . '2000';
                    $formula = is_string($vals) ? $vals : '"' . implode(',', $vals) . '"';
                    $x .= '<dataValidation type="list" allowBlank="1" showErrorMessage="0" sqref="' . $ref . '"><formula1>' . $esc($formula) . '</formula1></dataValidation>';
                }
                $x .= '</dataValidations>';
            }
            $zip->addFromString('xl/worksheets/sheet' . $i . '.xml', $x . '</worksheet>');
        }
        $zip->close();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }
}
