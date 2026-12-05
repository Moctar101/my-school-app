-- =====================================================================
--  تثبيت جديد للمنصة (قاعدة بيانات فارغة)
--  لقاعدتك الحالية استخدم upgrade.sql بدلاً من هذا الملف.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `schools` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `name_fr` VARCHAR(150) NULL,
  `stage` VARCHAR(10) NOT NULL DEFAULT 'primary',
  `city` VARCHAR(80) NULL,
  `phone` VARCHAR(40) NULL,
  `email` VARCHAR(120) NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending',
  `trial_ends` DATE NULL,
  `paid_until` DATE NULL,
  `is_exempt` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT NULL,
  `created_at` DATETIME NULL,
  `activated_at` DATETIME NULL,
  PRIMARY KEY (`id`), KEY `idx_schools_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) DEFAULT NULL,
  `role_id` INT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_tester` TINYINT(1) NOT NULL DEFAULT 0,
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `username` (`username`), KEY `idx_users_school` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `school_years` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `start_year` SMALLINT NULL,
  `school_id` INT NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_years_school` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `classes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `school_year_id` INT NOT NULL,
  `school_id` INT NOT NULL,
  `level_code` VARCHAR(4) NULL,
  `series` VARCHAR(4) NULL,
  `monthly_fee` DECIMAL(10,2) NULL,
  `is_default` TINYINT(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_class_per_year` (`school_id`, `school_year_id`, `name`),
  KEY `fk_classes_year` (`school_year_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `gender` VARCHAR(10) NOT NULL,
  `birth_date` DATE DEFAULT NULL,
  `national_id` VARCHAR(10) NULL,
  `school_number` BIGINT NOT NULL,
  `class_id` INT NOT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `guardian_name` VARCHAR(150) DEFAULT NULL,
  `guardian_phone` VARCHAR(15) DEFAULT NULL,
  `registration_date` DATE NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'active',
  `monthly_fee` DECIMAL(10,2) NULL,
  `fee_note` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_nid` (`school_id`, `national_id`), UNIQUE KEY `uq_students_number` (`school_id`, `school_number`),
  KEY `idx_student_class` (`class_id`), KEY `idx_students_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subjects` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `name_ar` VARCHAR(100) NOT NULL,
  `name_fr` VARCHAR(100) NULL,
  `max_score` DECIMAL(6,2) NOT NULL DEFAULT 20.00,
  `coefficient` DECIMAL(4,1) DEFAULT 1.0,
  `display_order` INT DEFAULT 0,
  PRIMARY KEY (`id`), KEY `idx_subjects_school` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subject_plans` (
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

CREATE TABLE `Results` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `term` VARCHAR(10) NOT NULL,
  `exam_type` VARCHAR(20) NOT NULL,
  `score` DECIMAL(6,2) NOT NULL,
  `note` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result` (`student_id`, `subject_id`, `academic_year_id`, `term`, `exam_type`),
  KEY `idx_results_lookup` (`school_id`, `class_id`, `academic_year_id`, `term`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `period` VARCHAR(30) NOT NULL DEFAULT '',
  `status` VARCHAR(10) NOT NULL DEFAULT 'absent',
  `subject_id` INT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `recorded_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_att_student_period` (`student_id`, `date`, `period`),
  KEY `idx_attendance_student` (`student_id`), KEY `idx_att_student_date` (`student_id`, `date`), KEY `idx_att_date` (`school_id`, `date`, `period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `staff_attendance` (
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

CREATE TABLE `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `period` DATE NOT NULL,
  `fee_type` VARCHAR(20) NOT NULL DEFAULT 'monthly',
  `paid_at` DATE NOT NULL,
  `method` VARCHAR(20) NULL,
  `reference` VARCHAR(60) NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `created_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_payments_student_period` (`student_id`, `period`), KEY `idx_payments_school_paid` (`school_id`, `paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expenses` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `date` DATE NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `category` VARCHAR(50) DEFAULT NULL,
  `recorded_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_expenses_school_date` (`school_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `role` VARCHAR(50) NOT NULL,
  `level` VARCHAR(50) DEFAULT NULL,
  `specialty` VARCHAR(100) DEFAULT NULL,
  `salary_type` VARCHAR(10) NOT NULL DEFAULT 'monthly',
  `salary_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `status` VARCHAR(10) DEFAULT 'active',
  `hire_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT DEFAULT NULL,
  PRIMARY KEY (`id`), KEY `idx_employees_school` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `salaries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `salary_type` VARCHAR(10) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `date` DATE NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `paid_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `employee_id` (`employee_id`), KEY `idx_salaries_school_date` (`school_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `school_id` INT NOT NULL DEFAULT 0,
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`school_id`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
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

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_la_user` (`username`, `attempted_at`), KEY `idx_la_ip` (`ip`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` INT NULL,
  `user_id` INT NULL,
  `action` VARCHAR(40) NOT NULL,
  `entity` VARCHAR(40) NOT NULL,
  `entity_id` INT NULL,
  `details` TEXT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_audit_school` (`school_id`, `id`), KEY `idx_audit_user` (`user_id`), KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سجل تعديل النقاط (المرحلة 1): من غيّر أي درجة، من كم إلى كم، ومتى
CREATE TABLE `grade_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `term` VARCHAR(10) NOT NULL,
  `exam_type` VARCHAR(20) NOT NULL,
  `old_score` DECIMAL(6,2) NULL,
  `new_score` DECIMAL(6,2) NULL,
  `user_id` INT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_gl_school` (`school_id`, `id`), KEY `idx_gl_student` (`school_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `roles` (`id`, `name`) VALUES (1, 'admin'), (2, 'observer'), (3, 'accountant'), (9, 'owner');
INSERT INTO `settings` (`school_id`, `setting_key`, `setting_value`) VALUES
  (0, 'platform_name', 'منصة تسيير المدارس'), (0, 'trial_days', '14'), (0, 'registration_open', '1');
-- بعد التنفيذ: ضع setup_key في config.php ثم افتح /setup لإنشاء حساب مالك المنصة.
