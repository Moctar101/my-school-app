<?php
declare(strict_types=1);

namespace App\Core;

/**
 * لغة وثيقة مطبوعة (كشف الدرجات): ar أو fr أو bi (ثنائي: العربية أولاً وتحتها الفرنسية).
 * مستقلة عن لغة واجهة المستخدم: تُحدَّد لكل مرحلة في الإعدادات (transcript_lang_primary / _secondary)،
 * ويمكن تغييرها لطبعة واحدة بـ ?lang=… . كل الدوال هنا تُرجع HTML مُهرَّباً جاهزاً للطباعة.
 */
final class DocLang
{
    public const MODES = ['ar' => 'doclang.ar', 'fr' => 'doclang.fr', 'bi' => 'doclang.bi'];

    public function __construct(public readonly string $mode)
    {
    }

    /** لغة الكشف لقسم: من ?lang إن صحّ، وإلا من إعداد مرحلته */
    public static function forStage(bool $primary, ?string $override = null): self
    {
        if ($override !== null && isset(self::MODES[$override])) {
            return new self($override);
        }
        $m = (string) Settings::get($primary ? 'transcript_lang_primary' : 'transcript_lang_secondary', $primary ? 'bi' : 'ar');
        return new self(isset(self::MODES[$m]) ? $m : 'ar');
    }

    /** لغة الأرقام والتواريخ والاتجاه: الفرنسية للكشف الفرنسي، والعربية للعربي والثنائي */
    public function locale(): string
    {
        return $this->mode === 'fr' ? 'fr' : 'ar';
    }

    public function dir(): string
    {
        return Lang::dir($this->locale());
    }

    public function isBi(): bool
    {
        return $this->mode === 'bi';
    }

    /** نص بمفتاح الترجمة: بلغة الكشف، أو بالعربية وتحتها الفرنسية في الثنائي */
    public function t(string $key, array $vars = []): string
    {
        if ($this->mode !== 'bi') {
            return e(Lang::get($key, $vars, $this->mode));
        }
        return $this->pair(Lang::get($key, $vars, 'ar'), Lang::get($key, $vars, 'fr'));
    }

    /** نص بمفتاح، ومتغيراته مفاتيح ترجمة هي أيضاً (مثل اسم الفصل): تُترجم كل منها بلغتها */
    public function tk(string $key, array $keyVars, array $vars = []): string
    {
        $one = static function (string $l) use ($key, $keyVars, $vars): string {
            return Lang::get($key, $vars + array_map(static fn($k) => Lang::get($k, [], $l), $keyVars), $l);
        };
        return $this->mode === 'bi' ? $this->pair($one('ar'), $one('fr')) : e($one($this->mode));
    }

    /** قيمة تُحسب لكل لغة: $fn(locale) ⇒ نص */
    public function each(callable $fn): string
    {
        return $this->mode === 'bi' ? $this->pair((string) $fn('ar'), (string) $fn('fr')) : e((string) $fn($this->mode));
    }

    /** قيمتان جاهزتان (عربية وفرنسية) حسب لغة الكشف */
    public function pair(string $ar, string $fr): string
    {
        return match ($this->mode) {
            'fr' => e($fr !== '' ? $fr : $ar),
            'ar' => e($ar !== '' ? $ar : $fr),
            default => $fr === '' || $fr === $ar ? e($ar) : e($ar) . '<span class="tr-alt" lang="fr" dir="ltr">' . e($fr) . '</span>',
        };
    }

    /** اسم المادة: name_ar / name_fr (يرجع للعربي إن غاب الفرنسي) */
    public function subject(array $s): string
    {
        return $this->pair((string) ($s['name_ar'] ?? ''), (string) ($s['name_fr'] ?? ''));
    }
}
