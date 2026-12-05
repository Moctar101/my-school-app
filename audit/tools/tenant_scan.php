<?php
/** يستخرج كل استدعاء DB::all/one/value/run ويُبلغ عمّا لا يذكر school_id ولا sid() ولا $schoolId */
$out = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../app')) as $f) {
    if (!str_ends_with((string) $f, '.php') || str_contains((string) $f, '/Upgrade/')) continue;
    $src = file_get_contents((string) $f);
    if (!preg_match_all('/DB::(all|one|value|run)\(/', $src, $m, PREG_OFFSET_CAPTURE)) continue;
    foreach ($m[0] as [$txt, $off]) {
        // اقتطاع الاستدعاء حتى قوس الإغلاق المطابق
        $depth = 0; $i = $off + strlen($txt) - 1; $len = strlen($src);
        for (; $i < $len; $i++) { if ($src[$i] === '(') $depth++; elseif ($src[$i] === ')' && --$depth === 0) break; }
        $call = substr($src, $off, $i - $off + 1);
        if (preg_match('/school_id|sid\(\)|\$schoolId|\$sid\b/', $call)) continue;
        $line = substr_count(substr($src, 0, $off), "\n") + 1;
        $out[] = str_replace(realpath(__DIR__ . '/../..') . '/', '', realpath((string) $f)) . ':' . $line . '  ' . preg_replace('/\s+/', ' ', mb_substr($call, 0, 150));
    }
}
sort($out);
echo implode("\n", $out), "\n", count($out), " calls without explicit school filter\n";
