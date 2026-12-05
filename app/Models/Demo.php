<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use App\Core\Settings;

/**
 * مدرسة عرض موريتانية واقعية: 6 أقسام من الأساسي إلى الثانوي، 150 تلميذاً، أساتذة مسندون إلى المواد،
 * درجات فصلين، دفعات (بعضها متأخر)، غيابات، مصاريف ورواتب.
 * البيانات حتمية (بذرة ثابتة): «إعادة التعيين» تعيدها إلى الحالة الأولى نفسها.
 * الإدراج بدفعات متعددة الأسطر حتى يبقى الإنشاء سريعاً على الاستضافة المجانية.
 */
final class Demo
{
    public const CODE = 'demo';
    public const LEVELS = ['1AF' => 1500, '3AF' => 1500, '6AF' => 1800, '1AC' => 2000, '3AC' => 2200, '1AL' => 2500];
    public const PER_CLASS = 25;

    private const MALE = ['محمد', 'أحمد', 'سيدي محمد', 'الشيخ', 'عبد الله', 'إبراهيم', 'المختار', 'يحيى', 'محمد الأمين', 'الحسن',
        'محمد المصطفى', 'أحمد سالم', 'سيدي أحمد', 'عبد الرحمن', 'محمد فال', 'إسلمو', 'محمدن', 'أباه', 'الداه', 'محمد يحيى'];
    private const FEMALE = ['فاطمة', 'مريم', 'خديجة', 'عائشة', 'آمنة', 'زينب', 'لالة', 'النها', 'السالكة', 'أم كلثوم',
        'مريم المختار', 'الغالية', 'منت الشيخ', 'تسلم', 'فاطمة الزهراء', 'خيرة', 'العالية', 'صفية', 'أمامة', 'الزهراء'];
    private const FAMILY = ['محمد', 'أحمد', 'سيدي', 'الشيخ', 'عبد الله', 'إبراهيم', 'المختار', 'اباه', 'محمد سالم', 'الطالب',
        'بوبكر', 'أحمدو', 'الحاج', 'محمدو', 'الدده', 'اعل'];
    private const TEACHERS = ['محمد عبد الله ولد الشيخ', 'أحمد ولد محمد سالم', 'فاطمة بنت أحمدو', 'سيدي ولد الطالب', 'مريم بنت المختار',
        'إبراهيم ولد بوبكر', 'عبد الرحمن ولد الحاج', 'خديجة بنت محمدو', 'الحسن ولد اعل', 'يحيى ولد الدده', 'آمنة بنت سيدي',
        'محمد الأمين ولد اباه', 'عائشة بنت الشيخ', 'المختار ولد أحمد', 'زينب بنت إبراهيم', 'الشيخ ولد محمد'];

    /** كلمة مرور حسابات العرض (admin / surv / compta): تُنشأ مرة وتبقى بعد إعادة التعيين */
    public static function password(): string
    {
        $p = (string) Settings::platform('demo_password', '');
        if ($p === '') {
            $p = 'Demo-' . substr(bin2hex(random_bytes(4)), 0, 6);
            Settings::set('demo_password', $p, 0);
        }
        return $p;
    }

    public static function find(): ?array
    {
        return DB::one('SELECT * FROM schools WHERE is_demo = 1 ORDER BY id LIMIT 1');
    }

    /** إنشاء مدرسة العرض (أو إرجاع الموجودة) */
    public static function create(): int
    {
        if ($s = self::find()) {
            return (int) $s['id'];
        }
        return DB::transaction(static function () {
            $id = DB::insert('schools', [
                'code' => School::freeCode(self::CODE), 'name' => 'مدرسة الأمل النموذجية (عرض)', 'name_fr' => 'École Al Amal (démo)',
                'stage' => 'both', 'city' => 'نواكشوط', 'phone' => '22000000', 'status' => 'active', 'is_exempt' => 1, 'is_demo' => 1,
                'created_at' => date('Y-m-d H:i:s'), 'activated_at' => date('Y-m-d H:i:s'),
                'notes' => 'مدرسة عرض: بيانات وهمية، تُعاد إلى حالتها الأولى من لوحة المنصة.',
            ]);
            self::populate($id);
            return $id;
        });
    }

    /** إعادة مدرسة العرض إلى حالتها الأولى (لا تمس أي مدرسة أخرى) */
    public static function reset(int $id): void
    {
        $s = DB::one('SELECT id, is_demo FROM schools WHERE id = ?', [$id]);
        if (!$s || !(int) $s['is_demo']) {
            throw new \RuntimeException('ليست مدرسة عرض.');
        }
        DB::transaction(static function () use ($id) {
            School::wipe($id);
            self::populate($id);
        });
    }

    /** إدراج دفعي: INSERT متعدد الأسطر بحزم من 400 */
    private static function bulk(string $table, array $cols, array $rows): void
    {
        $marks = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
        foreach (array_chunk($rows, 400) as $chunk) {
            DB::run("INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES ' . implode(',', array_fill(0, count($chunk), $marks)),
                array_merge(...$chunk));
        }
    }

    private static function pick(array $a): string
    {
        return $a[mt_rand(0, count($a) - 1)];
    }

    private static function phone(): string
    {
        return ['2', '3', '4'][mt_rand(0, 2)] . sprintf('%07d', mt_rand(0, 9999999));
    }

    public static function populate(int $id): void
    {
        mt_srand(20260);   // بيانات حتمية
        $today = date('Y-m-d');
        $start = (int) date('n') >= 9 ? (int) date('Y') : (int) date('Y') - 1;
        $yearId = DB::insert('school_years', ['school_id' => $id, 'name' => $start . '-' . ($start + 1), 'start_year' => $start]);
        foreach ([
            'current_year_id' => (string) $yearId, 'school_name' => 'مدرسة الأمل النموذجية (عرض)', 'school_name_fr' => 'École Al Amal (démo)',
            'school_phone' => '22000000', 'school_address' => 'تفرغ زينة، نواكشوط', 'director_name' => 'سيدي محمد ولد أحمد',
            'dren' => 'نواكشوط الغربية', 'monthly_fee' => '1500', 'school_slogan' => 'العلم نور',
        ] as $k => $v) {
            Settings::set($k, $v, $id);
        }
        School::seedExpenseCategories($id);

        // الحسابات: المدير والمراقب والمحاسب بكلمة مرور العرض
        $hash = password_hash(self::password(), PASSWORD_DEFAULT);
        $adminId = 0;
        foreach ([['admin', 'مدير العرض', 1], ['surv', 'مراقب العرض', 2], ['compta', 'محاسب العرض', 3]] as [$u, $n, $r]) {
            $uid = DB::insert('users', ['school_id' => $id, 'username' => $u, 'full_name' => $n, 'role_id' => $r, 'password_hash' => $hash]);
            $adminId = $adminId ?: $uid;
        }

        // الأقسام والمواد (قوالب المنهج الرسمي)
        $classes = [];
        foreach (self::LEVELS as $lv => $fee) {
            $series = Curriculum::normalizeSeries($lv, null);   // الجذع المشترك له شعبة افتراضية
            Curriculum::applyTemplate($id, $lv, $series);
            $cid = DB::insert('classes', ['school_id' => $id, 'school_year_id' => $yearId, 'name' => Curriculum::LEVELS[$lv] ?? $lv,
                'level_code' => $lv, 'series' => $series, 'monthly_fee' => $fee]);
            $plan = DB::all('SELECT subject_id, max_score FROM subject_plans WHERE school_id = ? AND level_code = ? AND COALESCE(series, \'\') = ? ORDER BY display_order',
                [$id, $lv, (string) $series]);
            $classes[] = ['id' => $cid, 'level' => $lv, 'fee' => $fee, 'plan' => $plan, 'primary' => Curriculum::isPrimary($lv)];
        }

        // الموظفون: معلم لكل قسم أساسي، وأستاذ لكل مادة في الإعدادي والثانوي، وطاقم إداري
        $teachers = self::TEACHERS;
        $nextTeacher = static function (string $level, string $spec) use (&$teachers, $id): int {
            $name = array_shift($teachers) ?? ('أستاذ ' . $spec);
            return DB::insert('employees', ['school_id' => $id, 'full_name' => $name, 'phone' => self::phone(), 'role' => 'teacher',
                'level' => $level, 'specialty' => $spec, 'salary_type' => 'monthly', 'salary_amount' => mt_rand(18, 30) * 1000,
                'hire_date' => date('Y-m-d', strtotime(mt_rand(2015, 2023) . '-10-01'))]);
        };
        $assign = [];
        $bySubject = [];
        foreach ($classes as $c) {
            if ($c['primary']) {
                $t = $nextTeacher('أساسي', 'معلم قسم');
                foreach ($c['plan'] as $p) {
                    $assign[] = [$id, $t, $c['id'], (int) $p['subject_id']];
                }
                continue;
            }
            foreach ($c['plan'] as $p) {
                $sub = (int) $p['subject_id'];
                if (!isset($bySubject[$sub])) {
                    $name = (string) DB::value('SELECT name_ar FROM subjects WHERE id = ?', [$sub]);
                    // التخصصات القريبة يدرّسها أستاذ واحد حتى يبقى العدد واقعياً
                    $bySubject[$sub] = count($teachers) > 2 ? $nextTeacher('إعدادي وثانوي', $name) : (int) array_values($bySubject)[mt_rand(0, count($bySubject) - 1)];
                }
                $assign[] = [$id, $bySubject[$sub], $c['id'], $sub];
            }
        }
        self::bulk('teacher_assignments', ['school_id', 'employee_id', 'class_id', 'subject_id'], $assign);
        // حسابات الأساتذة: prof1، prof2، ... بكلمة مرور العرض نفسها
        $n = 0;
        foreach (array_values(array_unique(array_column($assign, 1))) as $empId) {
            $n++;
            DB::insert('users', ['school_id' => $id, 'username' => 'prof' . $n, 'role_id' => 4, 'employee_id' => $empId, 'password_hash' => $hash,
                'full_name' => (string) DB::value('SELECT full_name FROM employees WHERE id = ?', [$empId])]);
        }
        // قفل النقاط: الفصل الأول مقفل منذ شهر، والثاني مفتوح لعشرين يوماً
        Settings::set('grade_lock_1', date('Y-m-d', strtotime('-30 days')), $id);
        Settings::set('grade_lock_2', date('Y-m-d', strtotime('+20 days')), $id);
        foreach ([['الحسين ولد سيدي', 'admin', 35000], ['أم كلثوم بنت محمد', 'accountant', 28000], ['بلال ولد أحمد', 'staff', 15000]] as [$n, $r, $sal]) {
            DB::insert('employees', ['school_id' => $id, 'full_name' => $n, 'phone' => self::phone(), 'role' => $r,
                'salary_type' => 'monthly', 'salary_amount' => $sal, 'hire_date' => ($start - 3) . '-09-15']);
        }

        // الأشهر المنقضية من السنة (شهر واحد على الأقل)
        $months = [];
        for ($i = 0; $i < 9; $i++) {
            $p = date('Y-m-01', strtotime(sprintf('%04d-10-01 +%d month', $start, $i)));
            if ($p > $today && $months) {
                break;
            }
            $months[] = $p;
        }
        $lastIdx = count($months) - 1;
        $paidDate = static fn(string $period) => min($today, date('Y-m-d', strtotime($period . ' +' . mt_rand(0, 9) . ' days')));

        // التلاميذ وتسجيلاتهم ودرجاتهم ودفعاتهم
        $number = 1000;
        $results = $payments = $absences = [];
        $methods = ['cash', 'cash', 'cash', 'bankily', 'bankily', 'masrvi', 'sedad'];
        foreach ($classes as $ci => $c) {
            $age = ['1AF' => 6, '3AF' => 8, '6AF' => 11, '1AC' => 12, '3AC' => 14, '1AL' => 15][$c['level']];
            $evals = Curriculum::evaluations($c['level']);
            for ($i = 0; $i < self::PER_CLASS; $i++) {
                $male = mt_rand(0, 1) === 1;
                $father = self::pick(self::MALE) . ' ولد ' . self::pick(self::FAMILY);
                $first = $male ? self::pick(self::MALE) : self::pick(self::FEMALE);
                $fatherFirst = explode(' ولد ', $father)[0];
                $name = $first . ($male ? ' ولد ' : ' بنت ') . $fatherFirst;
                $two = mt_rand(1, 100) <= 60;
                $mother = self::pick(self::FEMALE) . ' بنت ' . self::pick(self::FAMILY);
                $stu = DB::insert('students', [
                    'school_id' => $id, 'full_name' => $name, 'gender' => $male ? 'male' : 'female',
                    'birth_date' => sprintf('%04d-%02d-%02d', $start - $age - mt_rand(0, 1), mt_rand(1, 12), mt_rand(1, 28)),
                    'national_id' => $c['primary'] && mt_rand(0, 2) ? null : sprintf('%010d', 1100000000 + $ci * 1000 + $i * 7 + mt_rand(0, 6)),
                    'school_number' => ++$number, 'guardian_name' => $father, 'guardian_relation' => 'father', 'guardian_phone' => self::phone(),
                    'guardian2_name' => $two ? $mother : null, 'guardian2_relation' => $two ? 'mother' : null, 'guardian2_phone' => $two ? self::phone() : null,
                    'primary_guardian' => $two && mt_rand(1, 100) <= 30 ? 2 : 1, 'registration_date' => $start . '-10-0' . mt_rand(1, 9),
                ]);
                // ملف الرسوم: 6% معفى (منحة)، 8% تخفيض الإخوة، والباقي رسوم القسم
                $r = mt_rand(1, 100);
                $fee = $r <= 6 ? 0 : ($r <= 14 ? $c['fee'] - 500 : null);
                $enr = DB::insert('enrollments', ['school_id' => $id, 'student_id' => $stu, 'school_year_id' => $yearId, 'class_id' => $c['id'],
                    'monthly_fee' => $fee, 'fee_note' => $fee === 0 ? 'منحة' : ($fee !== null ? 'تخفيض الإخوة' : null)]);

                // الدرجات: مستوى ثابت لكل تلميذ مع تذبذب بين المواد والفصلين
                $ability = mt_rand(30, 95) / 100;
                foreach ([1, 2] as $term) {
                    foreach ($c['plan'] as $p) {
                        $max = $c['primary'] ? (float) $p['max_score'] : 20.0;
                        foreach ($evals as $ev) {
                            $s = $ability * $max + (mt_rand(-20, 20) / 100) * $max;
                            $results[] = [$id, $enr, (int) $p['subject_id'], $term, $ev, max(0, min($max, round($s * 2) / 2)), $adminId];
                        }
                    }
                }

                // الدفعات: رسوم التسجيل للجميع، ثم الأشهر حسب سلوك الأسرة
                $payments[] = [$id, $enr, 3000, $start . '-10-01', 'registration', $paidDate($start . '-10-01'), self::pick($methods), $adminId];
                if ($fee !== 0) {
                    $due = (float) ($fee ?? $c['fee']);
                    $b = mt_rand(1, 100);   // 70% منتظم، 18% متأخر شهراً أو شهرين، 6% جزئي، 6% متأخر منذ البداية
                    $paidUpTo = $b <= 70 ? $lastIdx : ($b <= 88 ? $lastIdx - mt_rand(1, 2) : ($b <= 94 ? $lastIdx : 0));
                    foreach ($months as $k => $period) {
                        if ($k > $paidUpTo) {
                            break;
                        }
                        $amount = ($b > 88 && $b <= 94 && $k === $lastIdx) ? round($due / 2) : $due;
                        $payments[] = [$id, $enr, $amount, $period, 'monthly', $paidDate($period), self::pick($methods), $adminId];
                    }
                }

                // الغياب: نحو 4 أيام في المتوسط خلال الأسابيع الستة الأخيرة
                $n = mt_rand(0, 8);
                $days = [];
                for ($k = 0; $k < $n; $k++) {
                    $d = date('Y-m-d', strtotime($today . ' -' . mt_rand(1, 42) . ' days'));
                    if ((int) date('N', strtotime($d)) >= 6 || $d < $start . '-10-01' || isset($days[$d])) {
                        continue;   // لا غياب في عطلة نهاية الأسبوع ولا قبل بداية السنة
                    }
                    $days[$d] = true;
                    $st = mt_rand(1, 10);
                    $absences[] = [$id, $enr, $d, 'اليوم كاملاً', $st <= 6 ? 'absent' : ($st <= 8 ? 'excused' : 'late'), $adminId];
                }
            }
        }
        self::bulk('results', ['school_id', 'enrollment_id', 'subject_id', 'term', 'exam_type', 'score', 'updated_by'], $results);
        self::bulk('payments', ['school_id', 'enrollment_id', 'amount', 'period', 'fee_type', 'paid_at', 'method', 'created_by'], $payments);
        self::bulk('attendance_students', ['school_id', 'enrollment_id', 'date', 'period', 'status', 'recorded_by'], $absences);

        // المصاريف والرواتب لكل شهر منقضٍ
        $cat = array_column(DB::all('SELECT id, name FROM expense_categories WHERE school_id = ?', [$id]), 'id', 'name');
        $exp = $sal = [];
        $staff = DB::all('SELECT id, salary_amount FROM employees WHERE school_id = ?', [$id]);
        foreach ($months as $k => $period) {
            $d = static fn(int $day) => min($today, date('Y-m-d', strtotime($period . ' +' . ($day - 1) . ' days')));
            $exp[] = [$id, $cat['كهرباء وماء'], mt_rand(18, 32) * 500, $d(12), 'فاتورة صوملك وسنده', $adminId];
            $exp[] = [$id, $cat['وقود'], mt_rand(8, 16) * 500, $d(6), 'وقود المولّد', $adminId];
            $exp[] = [$id, $cat['لوازم'], mt_rand(4, 12) * 500, $d(3), 'طباشير وأوراق وأقلام', $adminId];
            if ($k % 2 === 0) {
                $exp[] = [$id, $cat['صيانة'], mt_rand(6, 20) * 500, $d(20), 'إصلاح طاولات ونوافذ', $adminId];
            }
            if ($k === 0) {
                $exp[] = [$id, $cat['أثاث'], 45000, $d(2), 'سبورات وطاولات جديدة', $adminId];
            }
            if ($k < $lastIdx || (int) date('j') >= 28) {   // راتب الشهر يُصرف في آخره
                foreach ($staff as $e) {
                    $sal[] = [$id, (int) $e['id'], 'monthly', (float) $e['salary_amount'], $d(28), 'راتب ' . month_name((int) substr($period, 5, 2)), $adminId];
                }
            }
        }
        self::bulk('expenses', ['school_id', 'category_id', 'amount', 'date', 'note', 'recorded_by'], $exp);
        if ($sal) {
            self::bulk('salaries', ['school_id', 'employee_id', 'salary_type', 'amount', 'date', 'note', 'paid_by'], $sal);
        }
        mt_srand();   // إرجاع العشوائية لطبيعتها
    }
}
