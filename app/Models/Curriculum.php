<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Settings;
use App\Core\Tenant;

/**
 * المنظومة التربوية الموريتانية (برامج الإصلاح — القانون 2022-023):
 *  - التعليم الأساسي: 6 سنوات (1AF..6AF)
 *  - الإعدادي: 3 سنوات (1AC..3AC) ← شهادة الدروس الإعدادية
 *  - الثانوي: 3 سنوات (1AL..3AL)
 *      السنة الأولى: جذع مشترك (إنسانيات / علوم وتقنيات)
 *      السنة الثانية: 4 مسالك، السنة الثالثة (النهائية): 6 شعب ← الباكالوريا
 *  - النظام السابق (1AS..7AS) باقٍ للأقسام القائمة فقط.
 *
 * الضوارب منقولة من جداول «برامج التعليم الإعدادي والثانوي» (الجداول 30 و38 و39):
 *  مجموع الضوارب = 27 (1 إعدادي) · 28 (2 و3 إعدادي) · 30 (1 و2 ثانوي) · 32 (النهائية).
 *
 * التقييم:
 *  - الأساسي: لكل مادة نقطة قصوى (مجموعها 200)، الحساب العام = المجموع ÷ مجموع القصوى × 20 (= المجموع ÷ 10)
 *      ولا حساب عام ولا ترتيب لمن نقصته درجة مادة؛ والمعدل السنوي = متوسط الفصول الثلاثة عند اكتمالها
 *  - الإعدادي والثانوي: كل مادة من 20
 *      معدل المادة = (معدل الفرضين + الامتحان × وزن الامتحان) ÷ (1 + وزن الامتحان)
 *      المعدل العام = Σ(معدل المادة × الضارب) ÷ Σ الضوارب
 */
final class Curriculum
{
    public const LEVELS = [
        '1AF' => 'السنة الأولى أساسية', '2AF' => 'السنة الثانية أساسية', '3AF' => 'السنة الثالثة أساسية',
        '4AF' => 'السنة الرابعة أساسية', '5AF' => 'السنة الخامسة أساسية', '6AF' => 'السنة السادسة أساسية',
        '1AC' => 'السنة الأولى إعدادية', '2AC' => 'السنة الثانية إعدادية', '3AC' => 'السنة الثالثة إعدادية',
        '1AL' => 'السنة الأولى ثانوية (جذع مشترك)', '2AL' => 'السنة الثانية ثانوية', '3AL' => 'السنة الثالثة ثانوية (النهائية)',
        // النظام السابق — للأقسام القائمة فقط
        '1AS' => 'الأولى إعدادية (النظام السابق)', '2AS' => 'الثانية إعدادية (النظام السابق)', '3AS' => 'الثالثة إعدادية (النظام السابق)',
        '4AS' => 'الرابعة إعدادية (النظام السابق)', '5AS' => 'الخامسة ثانوية (النظام السابق)', '6AS' => 'السادسة ثانوية (النظام السابق)',
        '7AS' => 'السابعة ثانوية (النظام السابق)',
    ];

    /** تسميات قصيرة للتبويبات */
    public const SHORT = [
        '1AF' => '1 أساسي', '2AF' => '2 أساسي', '3AF' => '3 أساسي', '4AF' => '4 أساسي', '5AF' => '5 أساسي', '6AF' => '6 أساسي',
        '1AC' => '1 إعدادي', '2AC' => '2 إعدادي', '3AC' => '3 إعدادي',
        '1AL' => '1 ثانوي', '2AL' => '2 ثانوي', '3AL' => 'النهائية',
        '1AS' => '1AS', '2AS' => '2AS', '3AS' => '3AS', '4AS' => '4AS', '5AS' => '5AS', '6AS' => '6AS', '7AS' => '7AS',
    ];

    public const LEGACY = ['1AS', '2AS', '3AS', '4AS', '5AS', '6AS', '7AS'];

    public const LEVELS_FR = [
        '1AF' => '1ère année fondamentale', '2AF' => '2ème année fondamentale', '3AF' => '3ème année fondamentale',
        '4AF' => '4ème année fondamentale', '5AF' => '5ème année fondamentale', '6AF' => '6ème année fondamentale',
        '1AC' => '1ère année collège', '2AC' => '2ème année collège', '3AC' => '3ème année collège',
        '1AL' => '1ère année lycée (tronc commun)', '2AL' => '2ème année lycée', '3AL' => '3ème année lycée (terminale)',
        '1AS' => '1ère année secondaire', '2AS' => '2ème année secondaire', '3AS' => '3ème année secondaire',
        '4AS' => '4ème année secondaire', '5AS' => '5ème année secondaire', '6AS' => '6ème année secondaire',
        '7AS' => '7ème année secondaire',
    ];

    private const OLD_SERIES = ['LO' => 'الآداب الأصلية', 'LM' => 'الآداب العصرية', 'SN' => 'العلوم الطبيعية', 'M' => 'الرياضيات', 'T' => 'التقنية'];

    /** الشعب/المسالك حسب المستوى (المفتاح الأول هو الافتراضي) */
    public const SERIES_BY_LEVEL = [
        '1AL' => ['ST' => 'العلوم والتقنيات', 'LH' => 'الإنسانيات'],
        '2AL' => ['SE' => 'العلوم التجريبية', 'MT' => 'الرياضيات والتقنيات', 'LL' => 'الآداب واللغات', 'LO' => 'الآداب الأصلية'],
        '3AL' => ['SVT' => 'علوم الحياة والأرض والفيزياء والكيمياء', 'MPC' => 'الرياضيات والفيزياء والكيمياء',
                  'PCT' => 'الفيزياء والكيمياء وعلوم الأرض', 'LM' => 'الآداب العصرية', 'LG' => 'اللغات', 'LO' => 'الآداب الأصلية'],
        '5AS' => self::OLD_SERIES, '6AS' => self::OLD_SERIES, '7AS' => self::OLD_SERIES,
    ];

    /** كل رموز الشعب (للتحقق والعرض) */
    public const SERIES = [
        'ST' => 'العلوم والتقنيات', 'LH' => 'الإنسانيات', 'SE' => 'العلوم التجريبية', 'MT' => 'الرياضيات والتقنيات',
        'LL' => 'الآداب واللغات', 'LO' => 'الآداب الأصلية', 'LM' => 'الآداب العصرية', 'LG' => 'اللغات',
        'SVT' => 'علوم الحياة والأرض والفيزياء والكيمياء', 'MPC' => 'الرياضيات والفيزياء والكيمياء', 'PCT' => 'الفيزياء والكيمياء وعلوم الأرض',
        'SN' => 'العلوم الطبيعية', 'M' => 'الرياضيات', 'T' => 'التقنية',
    ];

    public const SERIES_FR = [
        'ST' => 'Sciences et techniques', 'LH' => 'Humanités', 'SE' => 'Sciences expérimentales', 'MT' => 'Mathématiques et techniques',
        'LL' => 'Lettres et langues', 'LO' => 'Lettres originelles', 'LM' => 'Lettres modernes', 'LG' => 'Langues',
        'SVT' => 'Sciences de la vie et de la terre, physique et chimie', 'MPC' => 'Mathématiques, physique et chimie', 'PCT' => 'Physique, chimie et sciences de la terre',
        'SN' => 'Sciences naturelles', 'M' => 'Mathématiques', 'T' => 'Technique',
    ];

    /** نوع المدرسة: المفاتيح فقط هنا، والتسميات بلغة الواجهة من stages() */
    public const STAGES = ['primary' => 'stage.primary', 'secondary' => 'stage.secondary', 'both' => 'stage.both'];

    // ---------------- التسميات بلغة الواجهة (الثوابت العربية أعلاه بيانات تُطابَق عند الاستيراد) ----------------

    private static function fr(?string $locale = null): bool
    {
        return ($locale ?? \App\Core\Lang::locale()) === 'fr';
    }

    /** @return array<string,string> رمز المستوى => اسمه */
    public static function levels(?string $locale = null): array
    {
        return self::fr($locale) ? self::LEVELS_FR : self::LEVELS;
    }

    public static function levelName(?string $level, ?string $locale = null): string
    {
        return self::levels($locale)[$level ?? ''] ?? \App\Core\Lang::get('lvl.undefined', [], $locale);
    }

    public static function seriesName(string $code, ?string $locale = null): string
    {
        return (self::fr($locale) ? self::SERIES_FR : self::SERIES)[$code] ?? $code;
    }

    /** @return array<string,string> كل الشعب بلغة الواجهة */
    public static function seriesList(): array
    {
        return self::fr() ? self::SERIES_FR : self::SERIES;
    }

    /** @return array<string,string> */
    public static function stages(): array
    {
        return array_map(static fn($k) => __($k), self::STAGES);
    }

    /** المواد المرجعية: مفتاح => [عربي, فرنسي, أسماء بديلة تُطابَق مع مواد موجودة] (بترتيب الجداول الرسمية) */
    public const SUBJECTS = [
        'islamic'  => ['التربية الإسلامية', 'Instruction islamique', []],
        'thought'  => ['الفكر الإسلامي والفلسفة', 'Pensée islamique et philosophie', ['الفكر الإسلامي']],
        'sharia'   => ['التشريع الإسلامي', 'Législation islamique', ['التشريع']],
        'quran'    => ['القرآن والحديث', 'Coran et Hadith', []],
        'civic'    => ['التربية المدنية', 'Instruction civique', []],
        'arabic'   => ['اللغة العربية', 'Arabe', ['العربية']],
        'french'   => ['اللغة الفرنسية', 'Français', ['الفرنسية']],
        'english'  => ['اللغة الإنجليزية', 'Anglais', ['الإنجليزية', 'اللغة الانجليزية']],
        'hg'       => ['التاريخ والجغرافيا', 'Histoire-Géographie', []],
        'philo'    => ['الفلسفة', 'Philosophie', []],
        'math'     => ['الرياضيات', 'Mathématiques', []],
        'sn'       => ['العلوم الطبيعية', 'Sciences naturelles', []],
        'svt'      => ['علوم الحياة والأرض', 'Sciences de la Vie et de la Terre', []],
        'pc'       => ['الفيزياء والكيمياء', 'Physique-Chimie', []],
        'techinfo' => ['التكنولوجيا والمعلوماتية', 'Technologie et informatique', []],
        'info'     => ['المعلوماتية', 'Informatique', ['الإعلامية']],
        'tech'     => ['التكنولوجيا', 'Technologie', []],
        'art'      => ['التربية الفنية', 'Éducation artistique', []],
        'eps'      => ['الرياضة البدنية', 'Éducation physique et sportive', ['التربية البدنية', 'التربية البدنية والرياضية']],
    ];

    /**
     * الأساسي: [مادة => النقطة القصوى] — جدول البرامج (مجموع كل سنة = 200، والحساب العام = المجموع ÷ 10)
     */
    private const PRIMARY = [
        '1AF' => ['islamic' => 40, 'arabic' => 80, 'math' => 40, 'civic' => 15, 'art' => 15, 'eps' => 10],
        '2AF' => ['islamic' => 30, 'arabic' => 50, 'math' => 40, 'civic' => 15, 'art' => 15, 'french' => 40, 'eps' => 10],
        '3AF' => ['islamic' => 30, 'arabic' => 50, 'math' => 40, 'civic' => 10, 'art' => 10, 'french' => 30, 'hg' => 10, 'sn' => 10, 'eps' => 10],
    ];

    /** الإعدادي (الجدول 30): [مادة => الضارب] */
    private const COLLEGE = [
        '1AC' => ['islamic' => 3, 'arabic' => 5, 'french' => 4, 'english' => 2, 'hg' => 1, 'civic' => 1, 'math' => 6, 'sn' => 2, 'techinfo' => 2, 'eps' => 1],
        '2AC' => ['islamic' => 3, 'arabic' => 5, 'french' => 4, 'english' => 2, 'hg' => 1, 'civic' => 1, 'math' => 6, 'sn' => 2, 'pc' => 1, 'techinfo' => 2, 'eps' => 1],
        '3AC' => ['islamic' => 3, 'arabic' => 5, 'french' => 4, 'english' => 2, 'hg' => 1, 'civic' => 1, 'math' => 6, 'sn' => 2, 'pc' => 1, 'techinfo' => 2, 'eps' => 1],
    ];

    /** الثانوي (الجدولان 38 و39): [مستوى][شعبة] => [مادة => الضارب] */
    private const LYCEE = [
        '1AL' => [
            'LH' => ['islamic' => 5, 'civic' => 1, 'arabic' => 6, 'french' => 4, 'english' => 3, 'hg' => 3, 'philo' => 2, 'math' => 2, 'sn' => 1, 'pc' => 1, 'info' => 1, 'eps' => 1],
            'ST' => ['islamic' => 2, 'civic' => 1, 'arabic' => 3, 'french' => 3, 'english' => 2, 'hg' => 1, 'philo' => 2, 'math' => 5, 'sn' => 5, 'pc' => 4, 'info' => 1, 'eps' => 1],
        ],
        '2AL' => [
            'LO' => ['thought' => 5, 'sharia' => 6, 'quran' => 3, 'civic' => 1, 'arabic' => 5, 'french' => 2, 'english' => 1, 'hg' => 2, 'math' => 2, 'sn' => 0.5, 'pc' => 0.5, 'info' => 1, 'eps' => 1],
            'LL' => ['islamic' => 2, 'civic' => 1, 'arabic' => 6, 'french' => 6, 'english' => 3, 'hg' => 2, 'philo' => 5, 'math' => 2, 'sn' => 0.5, 'pc' => 0.5, 'info' => 1, 'eps' => 1],
            'SE' => ['islamic' => 2, 'civic' => 1, 'arabic' => 2, 'french' => 2, 'english' => 2, 'hg' => 1, 'philo' => 1, 'math' => 5, 'sn' => 6, 'pc' => 5, 'info' => 2, 'eps' => 1],
            'MT' => ['islamic' => 2, 'civic' => 1, 'arabic' => 2, 'french' => 2, 'english' => 2, 'hg' => 1, 'philo' => 1, 'math' => 7, 'sn' => 4, 'pc' => 5, 'info' => 2, 'eps' => 1],
        ],
        '3AL' => [
            'LO'  => ['thought' => 6, 'sharia' => 7, 'quran' => 3, 'arabic' => 7, 'french' => 2, 'english' => 1, 'hg' => 3, 'math' => 2, 'eps' => 1],
            'LM'  => ['islamic' => 2, 'arabic' => 8, 'french' => 7, 'english' => 3, 'hg' => 3, 'philo' => 5, 'math' => 2, 'info' => 1, 'eps' => 1],
            'LG'  => ['islamic' => 2, 'arabic' => 8, 'french' => 7, 'english' => 5, 'hg' => 3, 'philo' => 3, 'math' => 2, 'info' => 1, 'eps' => 1],
            'PCT' => ['islamic' => 2, 'arabic' => 3, 'french' => 2, 'english' => 2, 'math' => 5, 'svt' => 7, 'pc' => 8, 'info' => 2, 'eps' => 1],
            'SVT' => ['islamic' => 2, 'arabic' => 3, 'french' => 2, 'english' => 2, 'math' => 5, 'svt' => 8, 'pc' => 7, 'info' => 2, 'eps' => 1],
            'MPC' => ['islamic' => 2, 'arabic' => 3, 'french' => 2, 'english' => 2, 'math' => 9, 'svt' => 4, 'pc' => 7, 'info' => 2, 'eps' => 1],
        ],
    ];

    /** النظام السابق (تقديري، للأقسام القائمة) */
    private const OLD_COLLEGE = ['islamic' => 2, 'arabic' => 3, 'french' => 3, 'english' => 2, 'math' => 3, 'sn' => 2,
        'pc' => 2, 'hg' => 2, 'civic' => 1, 'eps' => 1];
    private const OLD_LYCEE = [
        'M'  => ['math' => 7, 'pc' => 6, 'sn' => 2, 'arabic' => 2, 'french' => 2, 'english' => 2, 'philo' => 2, 'islamic' => 1, 'hg' => 1, 'eps' => 1],
        'SN' => ['sn' => 6, 'pc' => 5, 'math' => 5, 'arabic' => 2, 'french' => 2, 'english' => 2, 'philo' => 2, 'islamic' => 1, 'hg' => 1, 'eps' => 1],
        'LM' => ['arabic' => 4, 'french' => 4, 'philo' => 3, 'hg' => 3, 'english' => 3, 'math' => 2, 'islamic' => 2, 'sn' => 1, 'eps' => 1],
        'LO' => ['islamic' => 6, 'arabic' => 5, 'philo' => 2, 'hg' => 2, 'french' => 2, 'english' => 1, 'math' => 1, 'eps' => 1],
        'T'  => ['tech' => 6, 'math' => 5, 'pc' => 5, 'arabic' => 2, 'french' => 2, 'english' => 2, 'islamic' => 1, 'eps' => 1],
    ];

    public static function isPrimary(?string $level): bool
    {
        return $level === null || $level === '' || str_ends_with($level, 'AF');
    }

    public static function isLegacy(?string $level): bool
    {
        return in_array($level, self::LEGACY, true);
    }

    /** الشعب المتاحة لمستوى (فارغة = لا شعب) */
    public static function seriesFor(?string $level, ?string $locale = null): array
    {
        $opts = self::SERIES_BY_LEVEL[$level ?? ''] ?? [];
        if (self::fr($locale)) {
            foreach ($opts as $k => $v) {
                $opts[$k] = self::SERIES_FR[$k] ?? $v;
            }
        }
        return $opts;
    }

    public static function hasSeries(?string $level): bool
    {
        return self::seriesFor($level) !== [];
    }

    /** يعيد الشعبة إن كانت صالحة للمستوى، وإلا الافتراضية (أو null لمستوى بلا شعب) */
    public static function normalizeSeries(?string $level, ?string $series): ?string
    {
        $opts = self::seriesFor($level);
        if (!$opts) {
            return null;
        }
        return ($series !== null && isset($opts[$series])) ? $series : (string) array_key_first($opts);
    }

    public static function levelLabel(?string $level, ?string $series = null, ?string $locale = null): string
    {
        $l = self::levelName($level, $locale);
        $opts = self::seriesFor($level, $locale);
        return $series && isset($opts[$series]) ? $l . ' — ' . $opts[$series] : $l;
    }

    /** تعبير SQL لترتيب الأقسام حسب ترتيب المراحل (أساسي ← إعدادي ← ثانوي ← النظام السابق) */
    public static function orderSql(string $col = 'level_code'): string
    {
        $parts = [];
        foreach (array_keys(self::LEVELS) as $i => $code) {
            $parts[] = "WHEN '{$code}' THEN {$i}";
        }
        return "CASE {$col} " . implode(' ', $parts) . ' ELSE 99 END';
    }

    public static function shortLabel(string $level): string
    {
        if (self::fr()) {
            return $level === '3AL' ? 'Terminale' : $level;
        }
        return self::SHORT[$level] ?? $level;
    }

    /** المستويات الحالية حسب نوع المدرسة (بدون النظام السابق) */
    public static function levelsForStage(string $stage): array
    {
        return array_filter(self::levels(), static function ($k) use ($stage) {
            if (self::isLegacy($k)) {
                return false;
            }
            return $stage === 'both' || ($stage === 'primary' ? str_ends_with($k, 'AF') : !str_ends_with($k, 'AF'));
        }, ARRAY_FILTER_USE_KEY);
    }

    /** خيارات قائمة المستويات مجمّعة: [عنوان المجموعة => [رمز => تسمية]] */
    public static function levelGroups(string $stage): array
    {
        $cur = self::levelsForStage($stage);
        $groups = [];
        foreach (['AF' => __('lvlgrp.AF'), 'AC' => __('lvlgrp.AC'), 'AL' => __('lvlgrp.AL')] as $suf => $title) {
            $g = array_filter($cur, static fn($k) => str_ends_with($k, $suf), ARRAY_FILTER_USE_KEY);
            if ($g) {
                $groups[$title] = $g;
            }
        }
        if ($stage !== 'primary') {
            $groups[__('lvlgrp.legacy')] = array_intersect_key(self::levels(), array_flip(self::LEGACY));
        }
        return $groups;
    }

    /** القالب الافتراضي لمستوى/شعبة: [مادة => [max, coef]] */
    public static function template(string $level, ?string $series = null): array
    {
        if (str_ends_with($level, 'AF')) {
            $plan = self::PRIMARY[$level] ?? self::PRIMARY['3AF'];
            return array_map(static fn($max) => [$max, 1], $plan);
        }
        $series = self::normalizeSeries($level, $series);
        $plan = self::COLLEGE[$level]
            ?? self::LYCEE[$level][$series]
            ?? ($series !== null ? (self::OLD_LYCEE[$series] ?? self::OLD_LYCEE['SN']) : self::OLD_COLLEGE);
        return array_map(static fn($coef) => [20, $coef], $plan);
    }

    /** هل القالب مأخوذ من الجداول الرسمية (وليس تقديرياً)؟ */
    public static function isOfficial(string $level): bool
    {
        return str_ends_with($level, 'AF') || isset(self::COLLEGE[$level]) || isset(self::LYCEE[$level]);
    }

    /** تأكد من وجود مادة في مدرسة (بالاسم أو أحد أسمائها البديلة) وأعد معرفها */
    public static function ensureSubject(string $key, int $schoolId): int
    {
        [$ar, $fr, $aliases] = self::SUBJECTS[$key];
        $names = array_merge([$ar], $aliases);
        $id = DB::value('SELECT id FROM subjects WHERE school_id = ? AND name_ar IN (' . implode(',', array_fill(0, count($names), '?')) . ')
                         ORDER BY CASE WHEN name_ar = ? THEN 0 ELSE 1 END, id LIMIT 1', array_merge([$schoolId], $names, [$ar]));
        if ($id) {
            return (int) $id;
        }
        $order = array_search($key, array_keys(self::SUBJECTS), true) + 1;
        return DB::insert('subjects', ['school_id' => $schoolId, 'name_ar' => $ar, 'name_fr' => $fr, 'max_score' => 20, 'coefficient' => 1, 'display_order' => $order]);
    }

    /**
     * تطبيق القالب على مستوى/شعبة.
     * افتراضياً يضيف المواد الناقصة فقط. مع $overwrite يعيد أيضاً الضوارب/الدرجات القصوى والترتيب
     * إلى القيم الرسمية للمواد الموجودة في القالب (ولا يحذف المواد الإضافية).
     * @return array{added:int,updated:int}
     */
    public static function applyTemplate(int $schoolId, string $level, ?string $series = null, bool $overwrite = false): array
    {
        $series = self::normalizeSeries($level, $series);
        $added = $updated = 0;
        $order = 0;
        foreach (self::template($level, $series) as $key => [$max, $coef]) {
            $order++;
            $sid = self::ensureSubject($key, $schoolId);
            $row = DB::one(
                'SELECT id, max_score, coefficient, display_order FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series, \'\') = ? AND subject_id = ?',
                [$schoolId, $level, (string) $series, $sid]
            );
            if (!$row) {
                DB::insert('subject_plans', ['school_id' => $schoolId, 'level_code' => $level, 'series' => $series,
                    'subject_id' => $sid, 'max_score' => $max, 'coefficient' => $coef, 'display_order' => $order]);
                $added++;
            } elseif ($overwrite && ((float) $row['max_score'] != $max || (float) $row['coefficient'] != $coef || (int) $row['display_order'] !== $order)) {
                DB::update('subject_plans', ['max_score' => $max, 'coefficient' => $coef, 'display_order' => $order], (int) $row['id']);
                $updated++;
            }
        }
        return ['added' => $added, 'updated' => $updated];
    }

    /**
     * مواد قسم معين مع درجتها القصوى وضاربها.
     * إن لم يكن للقسم مستوى محدد (بيانات قديمة) تُستعمل كل مواد المدرسة.
     */
    public static function planForClass(array $class): array
    {
        $sid = Tenant::id();
        if (!empty($class['level_code'])) {
            $rows = DB::all(
                'SELECT sp.id AS plan_id, s.id, s.name_ar, s.name_fr, sp.max_score, sp.coefficient, sp.display_order
                 FROM subject_plans sp JOIN subjects s ON s.id = sp.subject_id
                 WHERE sp.school_id = ? AND sp.level_code = ? AND COALESCE(sp.series, \'\') = ?
                 ORDER BY sp.display_order, s.display_order, s.id',
                [$sid, $class['level_code'], (string) self::normalizeSeries($class['level_code'], $class['series'] ?? null)]
            );
            if ($rows) {
                return $rows;
            }
        }
        return DB::all('SELECT NULL AS plan_id, id, name_ar, name_fr, max_score, coefficient, display_order FROM subjects
                        WHERE school_id = ? ORDER BY display_order, id', [$sid]);
    }

    /** أنواع التقييم حسب المستوى */
    public static function evaluations(?string $level): array
    {
        return self::isPrimary($level) ? ['امتحان'] : ['فرض1', 'فرض2', 'امتحان']; // i18n-data: رموز التقييم المخزنة
    }

    public static function evalLabel(string $e): string
    {
        $k = ['فرض1' => 'eval.d1', 'فرض2' => 'eval.d2', 'امتحان' => 'eval.exam', 'اختبار' => 'eval.test'][$e] ?? null; // i18n-data: رموز التقييم المخزّنة
        return $k ? __($k) : $e;
    }

    public static function scale(?string $level): float
    {
        return self::isPrimary($level) ? (float) Settings::get('grade_scale', 20) : 20.0;
    }

    public static function passMark(?string $level): float
    {
        if (self::isPrimary($level)) {
            $p = Settings::get('primary_pass');
            return $p !== null ? (float) $p : self::scale($level) / 2;
        }
        return (float) Settings::get('secondary_pass', 10);
    }

    /** إنشاء أقسام افتراضية ومواد لمدرسة جديدة حسب نوعها (بالنظام الحالي) */
    public static function seedSchool(int $schoolId, string $stage, int $yearId): void
    {
        foreach (self::levelsForStage($stage) as $code => $label) {
            $seriesList = self::seriesFor($code) ?: [null => null];
            foreach ($seriesList as $s => $sLabel) {
                $s = $s === '' ? null : $s;
                DB::insert('classes', ['school_id' => $schoolId, 'school_year_id' => $yearId,
                    'name' => mb_substr($sLabel ? self::shortLabel($code) . ' — ' . $sLabel : $label, 0, 50),
                    'level_code' => $code, 'series' => $s]);
                self::applyTemplate($schoolId, $code, $s);
            }
        }
    }

    /** استنتاج المستوى من اسم قسم (مساعدة عند الترقية والتعديل) */
    public static function guessLevel(string $name): ?string
    {
        if (preg_match('/([1-7])\s*(AF|AS|AC|AL)\b/i', $name, $m) && isset(self::LEVELS[$m[1] . strtoupper($m[2])])) {
            return $m[1] . strtoupper($m[2]);
        }
        $map = ['الأولى' => 1, 'الاولى' => 1, 'الثانية' => 2, 'الثالثة' => 3, 'الرابعة' => 4, 'الخامسة' => 5, 'السادسة' => 6, 'السابعة' => 7, 'النهائية' => 3]; // i18n-data: أسماء أقسام عربية قديمة
        foreach ($map as $w => $n) {
            if (mb_strpos($name, $w) === false) {
                continue;
            }
            if (mb_strpos($name, 'إعداد') !== false || mb_strpos($name, 'اعداد') !== false) { // i18n-data: أسماء أقسام عربية قديمة
                return $n <= 3 ? $n . 'AC' : '4AS';
            }
            if (mb_strpos($name, 'ثانو') !== false || $w === 'النهائية') { // i18n-data: أسماء أقسام عربية قديمة
                return $n <= 3 ? $n . 'AL' : ($n <= 7 ? $n . 'AS' : null);
            }
            return $n <= 6 ? $n . 'AF' : null;
        }
        return null;
    }
}
