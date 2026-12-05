<?php
declare(strict_types=1);

namespace App\Core;

/**
 * مدقق مدخلات بسيط وصارم.
 * مثال: Validator::make($_POST, ['amount' => 'required|numeric|min:0', 'date' => 'required|date'])
 * يعيد [القيم النظيفة, الأخطاء]. الحقول غير المذكورة في القواعد تُهمل (لا إسناد جماعي).
 */
final class Validator
{
    private const LABELS = [
        'full_name' => 'الاسم الكامل', 'school_code' => 'رمز المدرسة', 'username' => 'اسم المستخدم', 'password' => 'كلمة المرور',
        'amount' => 'المبلغ', 'date' => 'التاريخ', 'category' => 'التصنيف', 'note' => 'الملاحظات',
        'national_id' => 'الرقم الوطني', 'school_number' => 'الرقم المدرسي', 'class_id' => 'القسم',
        'gender' => 'الجنس', 'birth_date' => 'تاريخ الميلاد', 'guardian_name' => 'اسم ولي الأمر',
        'guardian_phone' => 'هاتف ولي الأمر', 'guardian2_name' => 'اسم ولي الأمر الثاني', 'guardian2_phone' => 'هاتف ولي الأمر الثاني',
        'guardian_relation' => 'صلة ولي الأمر', 'guardian2_relation' => 'صلة ولي الأمر الثاني', 'primary_guardian' => 'ولي الأمر الأساسي',
        'purge_after_days' => 'مدة الأرشفة قبل الحذف النهائي', 'phone' => 'الهاتف', 'role' => 'الوظيفة', 'name' => 'الاسم',
        'salary_type' => 'نوع الراتب', 'salary_amount' => 'قيمة الراتب', 'employee_id' => 'الموظف',
        'hire_date' => 'تاريخ التوظيف', 'status' => 'الحالة', 'role_id' => 'الدور', 'student_id' => 'التلميذ',
        'paid_at' => 'تاريخ الدفع', 'monthly_fee' => 'الرسوم الشهرية', 'months' => 'الأشهر',
        'school_year_id' => 'السنة الدراسية', 'max_score' => 'الدرجة القصوى', 'name_ar' => 'اسم المادة',
    ];

    public static function make(array $input, array $rules): array
    {
        $clean = [];
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $rules_ = explode('|', $ruleString);
            $raw = $input[$field] ?? null;
            $value = is_string($raw) ? trim($raw) : $raw;
            $label = self::LABELS[$field] ?? $field;
            $nullable = in_array('nullable', $rules_, true);
            $empty = $value === null || $value === '' || $value === [];

            if ($empty) {
                if (in_array('required', $rules_, true)) {
                    $errors[$field] = "حقل «{$label}» مطلوب.";
                }
                $clean[$field] = $nullable ? null : ($value ?? null);
                continue;
            }
            if (is_array($value) && !in_array('array', $rules_, true)) {
                $errors[$field] = "قيمة «{$label}» غير صالحة.";
                continue;
            }

            foreach ($rules_ as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $err = null;
                switch ($name) {
                    case 'string':
                        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $value);
                        break;
                    case 'int':
                        if (!preg_match('/^-?\d+$/', (string) $value)) {
                            $err = "«{$label}» يجب أن يكون عدداً صحيحاً.";
                        } else {
                            $value = (int) $value;
                        }
                        break;
                    case 'numeric':
                        $v = str_replace([',', ' '], ['.', ''], (string) $value);
                        if (!is_numeric($v)) {
                            $err = "«{$label}» يجب أن يكون رقماً.";
                        } else {
                            $value = (float) $v;
                        }
                        break;
                    case 'min':
                        if (is_numeric($value) && !is_string($value) && $value < (float) $arg) {
                            $err = "«{$label}» يجب ألا يقل عن {$arg}.";
                        } elseif (is_string($value) && mb_strlen($value) < (int) $arg) {
                            $err = "«{$label}» قصير جداً (الحد الأدنى {$arg}).";
                        }
                        break;
                    case 'max':
                        if (is_numeric($value) && !is_string($value) && $value > (float) $arg) {
                            $err = "«{$label}» يجب ألا يتجاوز {$arg}.";
                        } elseif (is_string($value) && mb_strlen($value) > (int) $arg) {
                            $err = "«{$label}» أطول من المسموح ({$arg} حرفاً).";
                        }
                        break;
                    case 'date':
                        if (!self::isDate((string) $value)) {
                            $err = "«{$label}» ليس تاريخاً صالحاً.";
                        }
                        break;
                    case 'in':
                        if (!in_array((string) $value, explode(',', (string) $arg), true)) {
                            $err = "قيمة «{$label}» غير مسموحة.";
                        }
                        break;
                    case 'digits':
                        if (!preg_match('/^\d{' . (int) $arg . '}$/', (string) $value)) {
                            $err = "«{$label}» يجب أن يتكون من {$arg} أرقام.";
                        }
                        break;
                    case 'digits_between':
                        [$a, $b] = array_map('intval', explode(',', (string) $arg));
                        if (!preg_match('/^\d{' . $a . ',' . $b . '}$/', (string) $value)) {
                            $err = "«{$label}» يجب أن يتكون من {$a} إلى {$b} أرقام.";
                        }
                        break;
                    case 'phone':
                        $value = preg_replace('/[\s\-]/', '', (string) $value);
                        if (!preg_match('/^(\+?222)?[234]\d{7}$/', $value)) {
                            $err = "«{$label}» رقم هاتف غير صالح (8 أرقام).";
                        }
                        break;
                    case 'username':
                        if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', (string) $value)) {
                            $err = 'اسم المستخدم: من 3 إلى 50 حرفاً لاتينياً أو رقماً أو (_ . -).';
                        }
                        break;
                    case 'school_code':
                        $value = mb_strtolower(trim((string) $value));
                        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,18})[a-z0-9]$/', $value)) {
                            $err = 'رمز المدرسة: من 3 إلى 20 حرفاً لاتينياً صغيراً أو رقماً أو (-).';
                        }
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $err = "«{$label}» غير صالح.";
                        }
                        break;
                }
                if ($err !== null) {
                    $errors[$field] = $err;
                    break;
                }
            }
            $clean[$field] = $value;
        }
        return [$clean, $errors];
    }

    public static function isDate(string $v): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $v));
        return checkdate($m, $d, $y) && $y >= 1950 && $y <= 2100;
    }
}
