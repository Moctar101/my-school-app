-- =====================================================================
--  ترقية قاعدة البيانات الحالية إلى المنصة متعددة المدارس (الإصدار 3)
--  - آمن ولا يحذف أي بيانات، ويمكن تنفيذه أكثر من مرة.
--  - يصلح سواء نفّذت سكربت الترقية السابق أم لا.
--  - بياناتك الحالية تصبح «المدرسة رقم 1».
--  ⚠️ خذ نسخة احتياطية (Export) قبل التنفيذ. نفّذه من phpMyAdmin ← تبويب SQL.
-- =====================================================================
SET NAMES utf8mb4;

-- 1) المحرك والترميز
ALTER TABLE `attendance_students` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `classes`             ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `employees`           ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `expenses`            ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `payments`            ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `Results`             ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `roles`               ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `salaries`            ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `schools`             ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `school_years`        ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `students`            ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `subjects`            ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users`               ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2) المدارس (المستأجرون)
ALTER TABLE `schools`
  ADD COLUMN IF NOT EXISTS `name_fr` VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS `stage` VARCHAR(10) NOT NULL DEFAULT 'primary',
  ADD COLUMN IF NOT EXISTS `city` VARCHAR(80) NULL,
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(120) NULL,
  ADD COLUMN IF NOT EXISTS `status` VARCHAR(10) NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS `trial_ends` DATE NULL,
  ADD COLUMN IF NOT EXISTS `paid_until` DATE NULL,
  ADD COLUMN IF NOT EXISTS `is_exempt` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `notes` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `activated_at` DATETIME NULL;
ALTER TABLE `schools` MODIFY `created_at` DATETIME NULL;
-- مدرستك الحالية = المدرسة رقم 1، مفعّلة ومعفاة من الاشتراك (يمكنك تغيير ذلك من لوحة المنصة)
INSERT IGNORE INTO `schools` (`id`, `name`, `stage`, `status`, `is_exempt`, `created_at`, `activated_at`)
  VALUES (1, 'مدرسة أغلمبيت الحرة', 'primary', 'active', 1, NOW(), NOW());
UPDATE `schools` SET `status` = 'active', `is_exempt` = 1, `activated_at` = COALESCE(`activated_at`, NOW()) WHERE `id` = 1;

-- 3) المستخدمون: ربطهم بالمدرسة + حسابات الاختبار
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `school_id` INT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `is_tester` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `last_login_at` DATETIME NULL,
  ADD INDEX IF NOT EXISTS `idx_users_school` (`school_id`);
UPDATE `users` SET `school_id` = 1 WHERE `school_id` IS NULL AND `role_id` IN (1, 2, 3);
INSERT IGNORE INTO `roles` (`id`, `name`) VALUES (1, 'admin'), (2, 'observer'), (3, 'accountant'), (9, 'owner');

-- 4) السنوات والأقسام والمستويات
ALTER TABLE `school_years` ADD COLUMN IF NOT EXISTS `start_year` SMALLINT NULL AFTER `name`;
UPDATE `school_years` SET `start_year` = CAST(SUBSTRING(`name`, 1, 4) AS UNSIGNED) WHERE `start_year` IS NULL AND `name` REGEXP '^[0-9]{4}';
ALTER TABLE `classes` DROP INDEX IF EXISTS `name`;
ALTER TABLE `classes`
  ADD COLUMN IF NOT EXISTS `level_code` VARCHAR(4) NULL AFTER `school_id`,
  ADD COLUMN IF NOT EXISTS `series` VARCHAR(4) NULL AFTER `level_code`;
-- استنتاج المستوى من اسم القسم (مدرسة أساسية): يمكن تصحيحه لاحقاً من صفحة الأقسام
UPDATE `classes` SET `level_code` = CASE
    WHEN `name` LIKE '%الأولى%' OR `name` LIKE '%الاولى%' THEN '1AF'
    WHEN `name` LIKE '%الثانية%' THEN '2AF'
    WHEN `name` LIKE '%الثالثة%' THEN '3AF'
    WHEN `name` LIKE '%الرابعة%' THEN '4AF'
    WHEN `name` LIKE '%الخامسة%' THEN '5AF'
    WHEN `name` LIKE '%السادسة%' THEN '6AF'
    ELSE NULL END
  WHERE `level_code` IS NULL AND `school_id` = 1;

-- 5) التلاميذ
ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `school_id` INT NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `students` DROP INDEX IF EXISTS `national_id`;
ALTER TABLE `students` DROP INDEX IF EXISTS `school_number`;
ALTER TABLE `students`
  ADD UNIQUE INDEX IF NOT EXISTS `uq_students_nid` (`school_id`, `national_id`),
  ADD UNIQUE INDEX IF NOT EXISTS `uq_students_number` (`school_id`, `school_number`),
  ADD INDEX IF NOT EXISTS `idx_students_status` (`status`);
-- توحيد قيم الحالة القديمة
UPDATE `students` SET `status` = 'active' WHERE `status` IS NULL OR `status` NOT IN ('active', 'inactive');

-- 6) المواد وخطط المستويات (الضوارب والدرجات القصوى)
ALTER TABLE `subjects`
  ADD COLUMN IF NOT EXISTS `school_id` INT NOT NULL DEFAULT 1 AFTER `id`,
  ADD COLUMN IF NOT EXISTS `name_fr` VARCHAR(100) NULL AFTER `name_ar`,
  ADD COLUMN IF NOT EXISTS `max_score` DECIMAL(6,2) NOT NULL DEFAULT 20.00 AFTER `name_fr`,
  ADD INDEX IF NOT EXISTS `idx_subjects_school` (`school_id`);
ALTER TABLE `subjects` MODIFY `coefficient` DECIMAL(4,1) DEFAULT 1.0;
CREATE TABLE IF NOT EXISTS `subject_plans` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `level_code` VARCHAR(4) NOT NULL,
  `series` VARCHAR(4) NULL,
  `subject_id` INT NOT NULL,
  `max_score` DECIMAL(6,2) NOT NULL DEFAULT 20.00,
  `coefficient` DECIMAL(4,1) NOT NULL DEFAULT 1.0,
  `display_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), KEY `idx_plans_level` (`school_id`, `level_code`, `series`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- الدرجات القصوى حسب الكشف القديم (عدّلها من صفحة «المواد والضوارب» إن لزم)
UPDATE `subjects` SET `max_score` = 40, `name_fr` = COALESCE(`name_fr`, 'Éducation islamique') WHERE `school_id` = 1 AND `name_ar` LIKE '%سلام%' AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 80, `name_fr` = COALESCE(`name_fr`, 'Langue arabe')        WHERE `school_id` = 1 AND `name_ar` LIKE '%عرب%'  AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 40, `name_fr` = COALESCE(`name_fr`, 'Mathématiques')       WHERE `school_id` = 1 AND `name_ar` LIKE '%رياض%' AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 40, `name_fr` = COALESCE(`name_fr`, 'Langue française')    WHERE `school_id` = 1 AND `name_ar` LIKE '%فرنس%' AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 15, `name_fr` = COALESCE(`name_fr`, 'Éducation civique')   WHERE `school_id` = 1 AND `name_ar` LIKE '%مدني%' AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 15, `name_fr` = COALESCE(`name_fr`, 'Éducation artistique') WHERE `school_id` = 1 AND `name_ar` LIKE '%فني%' AND `max_score` = 20;
UPDATE `subjects` SET `max_score` = 10, `name_fr` = COALESCE(`name_fr`, 'Éducation physique')  WHERE `school_id` = 1 AND `name_ar` LIKE '%بدني%' AND `max_score` = 20;
-- خطة لكل مستوى مستعمل = كل مواد المدرسة الحالية (يحافظ على الكشوف كما كانت)
INSERT INTO `subject_plans` (`school_id`, `level_code`, `series`, `subject_id`, `max_score`, `coefficient`, `display_order`)
SELECT 1, lv.level_code, NULL, s.id, s.max_score, COALESCE(s.coefficient, 1), COALESCE(s.display_order, 0)
FROM (SELECT DISTINCT `level_code` FROM `classes` WHERE `school_id` = 1 AND `level_code` IS NOT NULL) lv
CROSS JOIN `subjects` s
WHERE s.school_id = 1
  AND NOT EXISTS (SELECT 1 FROM `subject_plans` p WHERE p.school_id = 1 AND p.level_code = lv.level_code AND p.subject_id = s.id);

-- 7) النتائج: فرضان + امتحان
ALTER TABLE `Results` ADD COLUMN IF NOT EXISTS `school_id` INT NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `Results` MODIFY `term` VARCHAR(10) NOT NULL, MODIFY `exam_type` VARCHAR(20) NOT NULL, MODIFY `score` DECIMAL(6,2) NOT NULL;
ALTER TABLE `Results` ADD INDEX IF NOT EXISTS `idx_results_lookup` (`school_id`, `class_id`, `academic_year_id`, `term`);

-- 8) الغياب: النوع (غائب/مبرر/متأخر) والمادة، وغياب الموظفين
ALTER TABLE `attendance_students`
  ADD COLUMN IF NOT EXISTS `status` VARCHAR(10) NOT NULL DEFAULT 'absent' AFTER `period`,
  ADD COLUMN IF NOT EXISTS `subject_id` INT NULL AFTER `status`,
  ADD INDEX IF NOT EXISTS `idx_att_date` (`school_id`, `date`, `period`);
ALTER TABLE `attendance_students` MODIFY `period` VARCHAR(30) NULL;
CREATE TABLE IF NOT EXISTS `staff_attendance` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'present',
  `note` VARCHAR(255) NULL,
  `recorded_by` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_staff_day` (`employee_id`, `date`), KEY `idx_staff_school_date` (`school_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) فهارس المالية
ALTER TABLE `payments` ADD INDEX IF NOT EXISTS `idx_payments_student_period` (`student_id`, `period`), ADD INDEX IF NOT EXISTS `idx_payments_school_paid` (`school_id`, `paid_at`);
ALTER TABLE `expenses` ADD INDEX IF NOT EXISTS `idx_expenses_school_date` (`school_id`, `date`);
ALTER TABLE `salaries` ADD INDEX IF NOT EXISTS `idx_salaries_school_date` (`school_id`, `date`);
ALTER TABLE `employees` MODIFY `salary_type` VARCHAR(10) NOT NULL DEFAULT 'monthly', MODIFY `status` VARCHAR(10) DEFAULT 'active';

-- 10) الإعدادات لكل مدرسة (0 = إعدادات المنصة)
CREATE TABLE IF NOT EXISTS `settings` (
  `school_id` INT NOT NULL DEFAULT 0,
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`school_id`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `school_id` INT NOT NULL DEFAULT 1 FIRST;
ALTER TABLE `settings` DROP PRIMARY KEY, ADD PRIMARY KEY (`school_id`, `setting_key`);
INSERT IGNORE INTO `settings` (`school_id`, `setting_key`, `setting_value`) VALUES
  (1, 'school_name', 'مدرسة أغلمبيت الحرة'), (1, 'school_name_fr', 'Ecoles Privées Agle Mbite'), (1, 'school_slogan', 'مثابرة - جد - تميز'),
  (0, 'platform_name', 'منصة تسيير المدارس'), (0, 'trial_days', '30'), (0, 'registration_open', '1');

-- 11) الاشتراكات، محاولات الدخول، سجل النشاط
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `paid_at` DATE NOT NULL,
  `period_from` DATE NULL,
  `period_to` DATE NOT NULL,
  `method` VARCHAR(40) NULL,
  `note` VARCHAR(255) NULL,
  `created_by` INT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`), KEY `idx_subs_school` (`school_id`), KEY `idx_subs_paid` (`paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_la_user` (`username`, `attempted_at`), KEY `idx_la_ip` (`ip`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` INT NULL,
  `user_id` INT NULL,
  `action` VARCHAR(40) NOT NULL,
  `entity` VARCHAR(40) NOT NULL,
  `entity_id` INT NULL,
  `details` TEXT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_audit_user` (`user_id`), KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `audit_log` ADD COLUMN IF NOT EXISTS `school_id` INT NULL AFTER `id`, ADD INDEX IF NOT EXISTS `idx_audit_school` (`school_id`, `id`);
UPDATE `audit_log` SET `school_id` = 1 WHERE `school_id` IS NULL AND `user_id` IN (SELECT `id` FROM `users` WHERE `school_id` = 1);

-- انتهى. الخطوة التالية: ضع setup_key في config.php وافتح /setup لإنشاء حساب مالك المنصة.
