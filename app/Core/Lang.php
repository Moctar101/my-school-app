<?php
declare(strict_types=1);

namespace App\Core;

/**
 * لغة الواجهة: العربية (افتراضياً، من اليمين لليسار) أو الفرنسية.
 *  - المستخدم المسجَّل: users.locale
 *  - الزائر (صفحة الدخول): كعكة lang
 * النصوص في lang/ar.php و lang/fr.php بمفاتيح؛ المفتاح الغائب يرجع إلى العربية ثم إلى المفتاح نفسه.
 */
final class Lang
{
    public const LOCALES = ['ar' => 'العربية', 'fr' => 'Français'];
    public const COOKIE = 'lang';

    private static ?string $locale = null;
    /** @var array<string, array<string, string>> */
    private static array $dicts = [];

    public static function locale(): string
    {
        if (self::$locale !== null) {
            return self::$locale;
        }
        $l = null;
        if (PHP_SAPI !== 'cli' || defined('LANG_IN_CLI')) {
            $u = Auth::rawUser();
            $l = $u['locale'] ?? null;
            if (!$l) {
                $c = $_COOKIE[self::COOKIE] ?? null;
                $l = is_string($c) ? $c : null;
            }
        }
        return self::$locale = isset(self::LOCALES[$l]) ? (string) $l : 'ar';
    }

    /** يفرض لغة (للطباعة بلغة معيّنة أو للاختبار)؛ null يعيدها إلى لغة المستخدم */
    public static function set(?string $locale): void
    {
        self::$locale = $locale !== null && isset(self::LOCALES[$locale]) ? $locale : null;
    }

    public static function dir(?string $locale = null): string
    {
        return ($locale ?? self::locale()) === 'ar' ? 'rtl' : 'ltr';
    }

    public static function isRtl(): bool
    {
        return self::dir() === 'rtl';
    }

    /** @return array<string, string> */
    public static function dict(string $locale): array
    {
        if (!isset(self::$dicts[$locale])) {
            $f = BASE_PATH . '/lang/' . $locale . '.php';
            $d = is_file($f) ? require $f : [];
            self::$dicts[$locale] = is_array($d) ? $d : [];
        }
        return self::$dicts[$locale];
    }

    /** @param array<string, string|int|float|null> $vars */
    public static function get(string $key, array $vars = [], ?string $locale = null): string
    {
        $locale ??= self::locale();
        $s = self::dict($locale)[$key] ?? self::dict('ar')[$key] ?? $key;
        if ($vars) {
            $map = [];
            foreach ($vars as $k => $v) {
                $map['{' . $k . '}'] = (string) $v;
            }
            $s = strtr($s, $map);
        }
        return $s;
    }

    /** نصوص JavaScript (مفاتيح js.* والعملة) بصيغة JSON آمنة داخل <script type="application/json"> */
    public static function jsJson(): string
    {
        $out = ['mru' => self::get('mru')];
        foreach (self::dict('ar') as $k => $_) {
            if (str_starts_with($k, 'js.')) {
                $out[$k] = self::get($k);
            }
        }
        return (string) json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** يحفظ اختيار اللغة: في حساب المستخدم إن كان مسجَّلاً، وفي كعكة على الجهاز دائماً */
    public static function remember(string $locale): void
    {
        if (!isset(self::LOCALES[$locale])) {
            return;
        }
        if ($id = Auth::id()) {
            DB::run('UPDATE users SET locale = ? WHERE id = ?', [$locale, $id]);
        }
        if (!headers_sent()) {
            setcookie(self::COOKIE, $locale, ['expires' => time() + 86400 * 365, 'path' => base_path_url() . '/',
                'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
        $_COOKIE[self::COOKIE] = $locale;
        self::$locale = $locale;
    }
}
