-- =====================================================================
--  الإصدار 4 — متطلبات المدارس الحرة الموريتانية
--  يُطبَّق تلقائياً عند أول زيارة بعد رفع الملفات (App\Core\Migrator).
--  هذا الملف بديل يدوي فقط (phpMyAdmin ← SQL) إن تعذّر التطبيق التلقائي.
--  خذ نسخة احتياطية (Export) قبل التنفيذ. (صياغة MariaDB: IF [NOT] EXISTS)
-- =====================================================================
SET NAMES utf8mb4;

-- الرقم الوطني اختياري (تلاميذ الأساسي غالباً بلا رقم وطني)
ALTER TABLE `students` MODIFY `national_id` VARCHAR(10) NULL;
UPDATE `students` SET `national_id` = NULL WHERE `national_id` = '';

-- رسوم شهرية خاصة بالقسم وبالتلميذ (فارغ = الافتراضي، 0 = معفى)
ALTER TABLE `classes`  ADD COLUMN IF NOT EXISTS `monthly_fee` DECIMAL(10,2) NULL;
ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `monthly_fee` DECIMAL(10,2) NULL,
                       ADD COLUMN IF NOT EXISTS `fee_note` VARCHAR(100) NULL;

-- الدفعات: نوع الرسوم، طريقة الدفع ومرجعها، والسماح بالدفع الجزئي (عدة دفعات للشهر نفسه)
ALTER TABLE `payments` ADD COLUMN IF NOT EXISTS `fee_type` VARCHAR(20) NOT NULL DEFAULT 'monthly',
                       ADD COLUMN IF NOT EXISTS `method` VARCHAR(20) NULL,
                       ADD COLUMN IF NOT EXISTS `reference` VARCHAR(60) NULL,
                       ADD INDEX IF NOT EXISTS `idx_payments_student_period` (`student_id`, `period`);
ALTER TABLE `payments` DROP INDEX IF EXISTS `uq_payment_month`;

ALTER TABLE `attendance_students` ADD INDEX IF NOT EXISTS `idx_att_student_date` (`student_id`, `date`);
