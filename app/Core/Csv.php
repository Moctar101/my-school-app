<?php
declare(strict_types=1);

namespace App\Core;

/**
 * تصدير CSV يفتح مباشرة في Excel بالعربية (UTF-8 BOM)
 * مع الحماية من حقن الصيغ (=, +, -, @) في الخلايا.
 */
final class Csv
{
    public static function download(string $filename, array $headers, iterable $rows): void
    {
        $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename) . '_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'safe'], $row));
        }
        fclose($out);
        exit;
    }

    private static function safe($v): string
    {
        $v = (string) ($v ?? '');
        if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($v)) {
            return "'" . $v;
        }
        return $v;
    }
}
