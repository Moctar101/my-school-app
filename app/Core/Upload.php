<?php
declare(strict_types=1);

namespace App\Core;

/**
 * رفع الصور بأمان:
 *  - فحص الحجم والنوع الحقيقي للملف (وليس الامتداد فقط)
 *  - إعادة ترميز الصورة عبر GD (يزيل أي شيفرة مخبأة داخل الملف وبيانات EXIF)
 *  - اسم عشوائي، وتخزين خارج المجلد العام (storage/uploads) وتقديمها عبر متحكم يتحقق من الصلاحية
 */
final class Upload
{
    public const MAX_BYTES = 4 * 1024 * 1024;
    /** أقصى عرض أو ارتفاع مقبول (صورة 4000×4000 تحتاج نحو 110MB عند فكّها في GD) */
    public const MAX_SIDE = 4000;

    /** @return array{0:?string,1:?string} [اسم الملف, رسالة الخطأ] */
    public static function image(array $file, string $subdir, int $maxSide = 600, string $format = 'jpg'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return [null, __('echec_du_televersement_de_la_photo')];
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            return [null, __('la_photo_depasse_4_mo')];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli') {
            return [null, __('fichier_invalide')];
        }
        if (!function_exists('imagecreatetruecolor')) {
            return [null, __('la_bibliotheque_gd_n_est_pas')];
        }
        $info = @getimagesize($tmp);
        $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (!$info || !in_array($info[2], $allowed, true)) {
            return [null, __('formats_autorises_jpg_png_ou_webp')];
        }
        [$w, $h] = $info;
        if ($w < 16 || $h < 16) {
            return [null, __('dimensions_de_l_image_trop_petites')];
        }
        if ($w > self::MAX_SIDE || $h > self::MAX_SIDE) {
            return [null, __('dimensions_de_l_image_trop_grandes') . $w . '×' . $h . __('maximum') . self::MAX_SIDE . '×' . self::MAX_SIDE
                . __('pixels_reduisez_la_ou_prenez_la')];
        }
        // فحص الذاكرة قبل فك الصورة: فكّها يحتاج عرض × ارتفاع × 4 بايت تقريباً، وتجاوز memory_limit
        // يُسقط الطلب بخطأ قاتل لا يمكن التقاطه (500)
        if (!self::fitsInMemory($w, $h)) {
            return [null, __('image_trop_lourde_pour_la_memoire') . $w . '×' . $h . __('reduisez_la_a_environ_2000_pixels')];
        }
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
            default        => false,
        };
        if (!$src) {
            return [null, __('lecture_de_l_image_impossible')];
        }
        $scale = min(1, $maxSide / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($format === 'png') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = BASE_PATH . '/storage/uploads/' . trim($subdir, '/');
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $format;
        $ok = $format === 'png' ? imagepng($dst, $dir . '/' . $name, 6) : imagejpeg($dst, $dir . '/' . $name, 85);
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) {
            return [null, __('enregistrement_de_l_image_impossible')];
        }
        return [$name, null];
    }

    /** تقدير الذاكرة اللازمة لفك صورة في GD (بالبايت): 4 بايت للبكسل × معامل احتياط، + الصورة المصغّرة */
    public static function estimateBytes(int $w, int $h, int $maxSide = 600): int
    {
        return (int) ($w * $h * 4 * 1.7) + $maxSide * $maxSide * 4 + 2 * 1024 * 1024;
    }

    /** memory_limit بالبايت (-1 = غير محدود ⇒ PHP_INT_MAX) */
    public static function memoryLimit(): int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    public static function fitsInMemory(int $w, int $h, int $maxSide = 600): bool
    {
        return memory_get_usage(true) + self::estimateBytes($w, $h, $maxSide) < self::memoryLimit();
    }

    /** مسار آمن لملف مرفوع (يمنع ../) */
    public static function path(string $subdir, ?string $name): ?string
    {
        // يقبل الأسماء الجديدة (32 رمزاً) والقديمة من النسخة السابقة (uniqid = 13 رمزاً)
        if (!$name || !preg_match('/^(?:[a-f0-9]{32}\.(?:jpg|png)|[a-f0-9]{13}\.(?:jpg|jpeg|png))$/', $name)) {
            return null;
        }
        $p = BASE_PATH . '/storage/uploads/' . trim($subdir, '/') . '/' . $name;
        return is_file($p) ? $p : null;
    }

    public static function remove(string $subdir, ?string $name): void
    {
        $p = self::path($subdir, $name);
        if ($p) {
            @unlink($p);
        }
    }

    public static function serve(string $path): void
    {
        $type = str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg';
        header('Content-Type: ' . $type);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'");
        readfile($path);
        exit;
    }
}
