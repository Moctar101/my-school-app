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
        'full_name' => 'field.full_name', 'school_code' => 'field.school_code', 'username' => 'field.username', 'password' => 'field.password',
        'amount' => 'field.amount', 'date' => 'field.date', 'category' => 'field.category', 'note' => 'field.note',
        'national_id' => 'field.national_id', 'school_number' => 'field.school_number', 'class_id' => 'field.class_id',
        'gender' => 'field.gender', 'birth_date' => 'field.birth_date', 'guardian_name' => 'field.guardian_name',
        'guardian_phone' => 'field.guardian_phone', 'guardian2_name' => 'field.guardian2_name', 'guardian2_phone' => 'field.guardian2_phone',
        'guardian_relation' => 'field.guardian_relation', 'guardian2_relation' => 'field.guardian2_relation', 'primary_guardian' => 'field.primary_guardian',
        'purge_after_days' => 'field.purge_after_days', 'phone' => 'field.phone', 'role' => 'field.role', 'name' => 'field.name',
        'salary_type' => 'field.salary_type', 'salary_amount' => 'field.salary_amount', 'employee_id' => 'field.employee_id',
        'hire_date' => 'field.hire_date', 'status' => 'field.status', 'role_id' => 'field.role_id', 'student_id' => 'field.student_id',
        'paid_at' => 'field.paid_at', 'monthly_fee' => 'field.monthly_fee', 'months' => 'field.months',
        'school_year_id' => 'field.school_year_id', 'max_score' => 'field.max_score', 'name_ar' => 'field.name_ar',
    ];

    public static function make(array $input, array $rules): array
    {
        $clean = [];
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $rules_ = explode('|', $ruleString);
            $raw = $input[$field] ?? null;
            $value = is_string($raw) ? trim($raw) : $raw;
            $label = isset(self::LABELS[$field]) ? __(self::LABELS[$field]) : $field;
            $nullable = in_array('nullable', $rules_, true);
            $empty = $value === null || $value === '' || $value === [];

            if ($empty) {
                if (in_array('required', $rules_, true)) {
                    $errors[$field] = __('val.required', ['f' => $label]);
                }
                $clean[$field] = $nullable ? null : ($value ?? null);
                continue;
            }
            if (is_array($value) && !in_array('array', $rules_, true)) {
                $errors[$field] = __('val.invalid_value', ['f' => $label]);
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
                            $err = __('val.int', ['f' => $label]);
                        } else {
                            $value = (int) $value;
                        }
                        break;
                    case 'numeric':
                        $v = str_replace([',', ' '], ['.', ''], (string) $value);
                        if (!is_numeric($v)) {
                            $err = __('val.numeric', ['f' => $label]);
                        } else {
                            $value = (float) $v;
                        }
                        break;
                    case 'min':
                        if (is_numeric($value) && !is_string($value) && $value < (float) $arg) {
                            $err = __('val.min', ['f' => $label, 'n' => $arg]);
                        } elseif (is_string($value) && mb_strlen($value) < (int) $arg) {
                            $err = __('val.min_len', ['f' => $label, 'n' => $arg]);
                        }
                        break;
                    case 'max':
                        if (is_numeric($value) && !is_string($value) && $value > (float) $arg) {
                            $err = __('val.max', ['f' => $label, 'n' => $arg]);
                        } elseif (is_string($value) && mb_strlen($value) > (int) $arg) {
                            $err = __('val.max_len', ['f' => $label, 'n' => $arg]);
                        }
                        break;
                    case 'date':
                        if (!self::isDate((string) $value)) {
                            $err = __('val.date', ['f' => $label]);
                        }
                        break;
                    case 'in':
                        if (!in_array((string) $value, explode(',', (string) $arg), true)) {
                            $err = __('val.in', ['f' => $label]);
                        }
                        break;
                    case 'digits':
                        if (!preg_match('/^\d{' . (int) $arg . '}$/', (string) $value)) {
                            $err = __('val.digits', ['f' => $label, 'n' => $arg]);
                        }
                        break;
                    case 'digits_between':
                        [$a, $b] = array_map('intval', explode(',', (string) $arg));
                        if (!preg_match('/^\d{' . $a . ',' . $b . '}$/', (string) $value)) {
                            $err = __('val.digits_between', ['f' => $label, 'a' => $a, 'b' => $b]);
                        }
                        break;
                    case 'phone':
                        $value = preg_replace('/[\s\-]/', '', (string) $value);
                        if (!preg_match('/^(\+?222)?[234]\d{7}$/', $value)) {
                            $err = __('val.phone', ['f' => $label]);
                        }
                        break;
                    case 'username':
                        if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', (string) $value)) {
                            $err = __('nom_d_utilisateur_3_a_50');
                        }
                        break;
                    case 'school_code':
                        $value = mb_strtolower(trim((string) $value));
                        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,18})[a-z0-9]$/', $value)) {
                            $err = __('code_d_etablissement_3_a_20');
                        }
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $err = __('val.invalid', ['f' => $label]);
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
