<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Settings;

/**
 * قواعد الرسوم في المدارس الحرة:
 *  - الرسوم الشهرية المستحقة = رسوم التلميذ الخاصة ← وإلا رسوم القسم ← وإلا الرسوم العامة في الإعدادات.
 *  - رسوم التلميذ = 0 تعني «معفى» (منحة، ابن موظف…)، وقيمة أقل من العامة = تخفيض (إخوة…).
 *  - إن لم تُحدَّد أي رسوم (الإعدادات = 0) يبقى السلوك القديم: أي دفعة للشهر تعني أنه مدفوع.
 *  - يُقبل الدفع الجزئي: الشهر «جزئي» حتى يبلغ مجموع دفعاته المبلغ المستحق.
 */
final class Fee
{
    public const TYPES = [
        'monthly'      => 'fee.type.monthly',
        'registration' => 'fee.type.registration',
        'transport'    => 'fee.type.transport',
        'books'        => 'fee.type.books',
        'uniform'      => 'fee.type.uniform',
        'exam'         => 'fee.type.exam',
        'other'        => 'fee.type.other',
    ];

    /** طرق الدفع الشائعة في موريتانيا */
    public const METHODS = [
        'cash'    => 'fee.method.cash',
        'bankily' => 'fee.method.bankily',
        'masrvi'  => 'fee.method.masrvi',
        'sedad'   => 'fee.method.sedad',
        'bank'    => 'fee.method.bank',
        'cheque'  => 'fee.method.cheque',
        'other'   => 'fee.method.other',
    ];

    public const STATUS_LABELS = ['paid' => 'fee.status.paid', 'partial' => 'fee.status.partial', 'unpaid' => 'fee.status.unpaid', 'exempt' => 'fee.status.exempt'];

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function types(): array
    {
        return array_map(static fn($k) => __($k), self::TYPES);
    }

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function methods(): array
    {
        return array_map(static fn($k) => __($k), self::METHODS);
    }

    /** @return array<string,string> مترجمة بلغة الواجهة */
    public static function statusLabels(): array
    {
        return array_map(static fn($k) => __($k), self::STATUS_LABELS);
    }

    /**
     * الرسوم الشهرية المستحقة على تلميذ.
     * يحتاج الصف: monthly_fee (التلميذ) و class_fee (القسم).
     * @return float|null null = غير محددة
     */
    public static function due(array $student): ?float
    {
        if (isset($student['monthly_fee']) && $student['monthly_fee'] !== '') {
            return max(0.0, (float) $student['monthly_fee']);
        }
        if (isset($student['class_fee']) && $student['class_fee'] !== '') {
            return max(0.0, (float) $student['class_fee']);
        }
        $d = (float) Settings::get('monthly_fee', 0);
        return $d > 0 ? $d : null;
    }

    public static function status(?float $due, float $paid): string
    {
        if ($due === null) {
            return $paid > 0 ? 'paid' : 'unpaid';
        }
        if ($due <= 0) {
            return 'exempt';
        }
        if ($paid >= $due - 0.001) {
            return 'paid';
        }
        return $paid > 0 ? 'partial' : 'unpaid';
    }

    /** المتبقي من شهر (null = غير معروف لأن الرسوم غير محددة) */
    public static function remaining(?float $due, float $paid): ?float
    {
        return $due === null ? null : max(0.0, $due - $paid);
    }

    public static function typeLabel(?string $type): string
    {
        return isset(self::TYPES[$type ?? 'monthly']) ? __(self::TYPES[$type ?? 'monthly']) : (string) $type;
    }

    public static function methodLabel(?string $m): string
    {
        return $m ? (isset(self::METHODS[$m]) ? __(self::METHODS[$m]) : $m) : __(self::METHODS['cash']);
    }

    /** وصف سطر دفعة في الوصولات والسجلات */
    public static function lineLabel(array $p): string
    {
        $type = $p['fee_type'] ?? 'monthly';
        if ($type === 'monthly') {
            return __('frais_du_mois') . month_name((int) substr((string) $p['period'], 5, 2)) . ' ' . substr((string) $p['period'], 0, 4);
        }
        return self::typeLabel($type);
    }
}
