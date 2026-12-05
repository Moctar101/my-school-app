<?php
/**
 * فحص الترجمة (بلا قاعدة بيانات ولا خادم): php tests/i18n.php
 *  1) لا نص عربي مكتوب مباشرة في القوالب أو في شيفرة PHP/JS (التعليقات مستثناة)،
 *     إلا سطر يحمل الوسم i18n-data (بيانات مخزّنة أو قديمة تُقارن، لا نصوص واجهة)
 *     أو ملفات البيانات المسموحة أدناه.
 *  2) كل مفتاح في lang/ar.php موجود في lang/fr.php والعكس، بالمتغيرات {x} نفسها، ولا عربية في الفرنسية.
 *  3) كل __('مفتاح') ثابت مستعمل في الشيفرة موجود في ملفات اللغة.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$ar = require $root . '/lang/ar.php';
$fr = require $root . '/lang/fr.php';
$errors = [];
$AR = '/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

// ملفات بيانات: أسماء عربية مخزّنة (مدرسة العرض، رؤوس الاستيراد القديمة، المناهج، أسماء اللغات، الترحيلات)
$dataFiles = ['app/Models/Demo.php', 'app/Core/Migrator.php', 'app/Core/Lang.php'];
// ملفات تُسمح فيها العربية داخل تعريفات الثوابت فقط (const ... = [...];)
$constFiles = ['app/Models/Importer.php', 'app/Models/Curriculum.php'];

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app', FilesystemIterator::SKIP_DOTS));
$usedKeys = [];
foreach ($files as $f) {
    $path = (string) $f;
    if (!str_ends_with($path, '.php') || str_contains($path, '/app/config/')) {
        continue;
    }
    $rel = substr($path, strlen($root) + 1);
    $src = (string) file_get_contents($path);
    $lines = explode("\n", $src);
    $tokens = token_get_all($src);
    $inConst = false;
    // المفاتيح الثابتة المستعملة: __('key') أو Lang::get('key', …)
    preg_match_all("/(?:\\b__|Lang::get)\\(\\s*'([^'\\\\]+)'\\s*[,)]/", $src, $mm, PREG_OFFSET_CAPTURE);
    foreach ($mm[1] as [$k, $off]) {
        $usedKeys[$k][] = $rel . ':' . (substr_count($src, "\n", 0, $off) + 1);
    }
    foreach ($tokens as $i => $t) {
        if (!is_array($t)) {
            if ($t === ';') {
                $inConst = false;
            }
            continue;
        }
        [$id, $text, $line] = $t;
        if ($id === T_CONST) {
            $inConst = true;
        }
        if (in_array($id, [T_COMMENT, T_DOC_COMMENT], true) || !preg_match($AR, $text)) {
            continue;
        }
        if (in_array($rel, $dataFiles, true) || ($inConst && in_array($rel, $constFiles, true))) {
            continue;
        }
        // سطر موسوم (قد يمتد الرمز على عدة أسطر: نفحص كل أسطره)
        $span = substr_count($text, "\n");
        $marked = false;
        for ($l = $line; $l <= $line + $span; $l++) {
            if (str_contains($lines[$l - 1] ?? '', 'i18n-data')) {
                $marked = true;
            }
        }
        if ($marked) {
            continue;
        }
        $kind = $id === T_INLINE_HTML ? 'HTML' : 'PHP';
        $errors[] = "$kind عربي مباشر: $rel:$line  " . mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 70);
    }
}

// JavaScript: نصوص عربية خارج التعليقات (الأرقام العربية [٠-٩] في التعابير النمطية مسموحة)
foreach (glob($root . '/assets/js/*.js') as $js) {
    $src = (string) file_get_contents($js);
    // حذف التعليقات متعددة الأسطر مع حفظ أرقام الأسطر
    $src = (string) preg_replace_callback('#/\*.*?\*/#s', static fn($m) => str_repeat("\n", substr_count($m[0], "\n")), $src);
    foreach (explode("\n", $src) as $n => $l) {
        if (str_contains($l, 'i18n-data')) {
            continue;
        }
        $code = preg_replace(['#(^|\s)//.*$#', '#\[٠-٩\]#u'], ['', ''], $l);
        if (preg_match($AR, (string) $code)) {
            $errors[] = 'JS عربي مباشر: ' . substr($js, strlen($root) + 1) . ':' . ($n + 1) . '  ' . mb_substr(trim($l), 0, 70);
        }
    }
}

// ملفات اللغة
foreach (array_diff_key($ar, $fr) as $k => $_) {
    $errors[] = "مفتاح ناقص في fr.php: $k";
}
foreach (array_diff_key($fr, $ar) as $k => $_) {
    $errors[] = "مفتاح ناقص في ar.php: $k";
}
$vars = static function (string $s): array {
    preg_match_all('/\{([a-z_0-9]+)\}/', $s, $m);
    $v = array_unique($m[1]);
    sort($v);
    return $v;
};
foreach ($fr as $k => $v) {
    if (!isset($ar[$k])) {
        continue;
    }
    if (trim((string) $v) === '' && trim((string) $ar[$k]) !== '') {
        $errors[] = "ترجمة فرنسية فارغة: $k";
    }
    if (preg_match($AR, (string) $v)) {
        $errors[] = "عربية داخل fr.php: $k";
    }
    if ($vars((string) $v) !== $vars((string) $ar[$k])) {
        $errors[] = "المتغيرات {…} مختلفة بين اللغتين: $k";
    }
}
foreach ($usedKeys as $k => $where) {
    if (!isset($ar[$k])) {
        $errors[] = "مفتاح مستعمل وغير معرَّف: $k (" . $where[0] . ')';
    }
}
// قيم الإعدادات الافتراضية @key
preg_match_all("/'@([a-z_.]+)'/", (string) file_get_contents($root . '/app/Core/Settings.php'), $m);
foreach ($m[1] as $k) {
    if (!isset($ar[$k])) {
        $errors[] = "مفتاح إعداد افتراضي غير معرَّف: $k";
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n" . count($errors) . " خطأ ترجمة\n");
    exit(1);
}
echo 'i18n OK: ' . count($ar) . ' مفتاحاً، ' . count($usedKeys) . " مفتاحاً مستعملاً\n";
