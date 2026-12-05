-- =====================================================================
--  قاعدة بيانات المنصة: البنية النهائية (المرحلة 2-أ)
--  تثبيت جديد: نفّذ هذا الملف على قاعدة فارغة، ثم افتح /setup.
--  الترقيات بعد الإطلاق: App\Core\Migrator (تلقائياً عند أول زيارة).
--
--  مبادئ البنية:
--   * كل جدول خاص بمدرسة فيه school_id، والمفاتيح الأجنبية مركّبة (school_id, x_id)
--     فلا يمكن ربط سجل بسجل من مدرسة أخرى حتى لو أخطأ الكود.
--   * التلميذ ← تسجيل سنوي (enrollments) ← النتائج والغياب والدفعات.
--     الترحيل ينشئ تسجيلاً جديداً، فيبقى تاريخ التلميذ كاملاً.
--   * الحذف: ما له أثر مالي (دفعات، رواتب) لا يُحذف (RESTRICT) بل يُؤرشف.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
--  المنصة
-- ---------------------------------------------------------------------
CREATE TABLE `schools` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,               -- رمز المدرسة عند الدخول (مثل najah)
  `name` VARCHAR(150) NOT NULL,
  `name_fr` VARCHAR(150) NULL,
  `stage` VARCHAR(10) NOT NULL DEFAULT 'primary',
  `city` VARCHAR(80) NULL,
  `phone` VARCHAR(40) NULL,
  `email` VARCHAR(120) NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'active',
  `trial_ends` DATE NULL,
  `paid_until` DATE NULL,
  `is_exempt` TINYINT(1) NOT NULL DEFAULT 0,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT NULL,
  `created_at` DATETIME NULL,
  `activated_at` DATETIME NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_schools_code` (`code`), KEY `idx_schools_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `platform_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`setting_key`)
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
  PRIMARY KEY (`id`), KEY `idx_subs_school` (`school_id`), KEY `idx_subs_paid` (`paid_at`),
  CONSTRAINT `fk_subs_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subs_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سجلات (بلا مفاتيح أجنبية عمداً: تبقى بعد حذف ما تتحدث عنه)
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(130) NOT NULL,          -- «رمز المدرسة/اسم المستخدم»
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

-- ---------------------------------------------------------------------
--  المدرسة: الإعدادات والمستخدمون والموظفون
-- ---------------------------------------------------------------------
CREATE TABLE `settings` (
  `school_id` INT NOT NULL,
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`school_id`, `setting_key`),
  CONSTRAINT `fk_settings_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `role` VARCHAR(50) NOT NULL,               -- teacher, director, supervisor, accountant, guard, cleaner, driver, other
  `level` VARCHAR(50) NULL,
  `specialty` VARCHAR(100) NULL,
  `salary_type` VARCHAR(10) NOT NULL DEFAULT 'monthly',
  `salary_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `hire_date` DATE NULL,
  `archived_at` DATETIME NULL,               -- NULL = يعمل حالياً
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_employees_tenant` (`school_id`, `id`), KEY `idx_employees_archived` (`school_id`, `archived_at`),
  CONSTRAINT `fk_employees_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NULL,                      -- NULL = مالك المنصة
  `username` VARCHAR(100) NOT NULL,          -- فريد داخل المدرسة فقط
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NULL,
  `role_id` INT NOT NULL,
  `employee_id` INT NULL,                    -- حساب الأستاذ مرتبط بملفه في الموظفين
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_tester` TINYINT(1) NOT NULL DEFAULT 0,
  `locale` VARCHAR(5) NOT NULL DEFAULT 'ar',         -- لغة الواجهة: ar | fr
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_users_login` (`school_id`, `username`), UNIQUE KEY `uq_users_employee` (`employee_id`),
  CONSTRAINT `fk_users_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_users_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «تذكرني» 30 يوماً: الكعكة = selector.validator، ويُخزَّن هنا sha256(validator) فقط
CREATE TABLE `remember_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `selector` CHAR(24) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `device` VARCHAR(120) NOT NULL DEFAULT '',
  `ua_hash` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL,
  `last_used_at` DATETIME NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_rt_selector` (`selector`), KEY `idx_rt_user` (`user_id`),
  CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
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
  PRIMARY KEY (`id`), UNIQUE KEY `uq_staff_day` (`employee_id`, `date`), KEY `idx_staff_school_date` (`school_id`, `date`),
  CONSTRAINT `fk_staffatt_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staffatt_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `salaries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `salary_type` VARCHAR(10) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `date` DATE NOT NULL,
  `note` VARCHAR(255) NULL,
  `paid_by` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_salaries_school_date` (`school_id`, `date`),
  -- موظف له رواتب مدفوعة لا يُحذف نهائياً (يُؤرشف)
  CONSTRAINT `fk_salaries_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_salaries_user` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expense_categories` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_expcat_tenant` (`school_id`, `id`), UNIQUE KEY `uq_expcat_name` (`school_id`, `name`),
  CONSTRAINT `fk_expcat_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expenses` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `category_id` INT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `date` DATE NOT NULL,
  `note` VARCHAR(255) NULL,
  `recorded_by` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_expenses_school_date` (`school_id`, `date`),
  CONSTRAINT `fk_expenses_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  -- تصنيف مستعمل لا يُحذف
  CONSTRAINT `fk_expenses_category` FOREIGN KEY (`school_id`, `category_id`) REFERENCES `expense_categories` (`school_id`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_expenses_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  السنوات والأقسام والمواد
-- ---------------------------------------------------------------------
CREATE TABLE `school_years` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `start_year` SMALLINT NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_years_tenant` (`school_id`, `id`), UNIQUE KEY `uq_years_name` (`school_id`, `name`),
  CONSTRAINT `fk_years_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `classes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `school_year_id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `level_code` VARCHAR(4) NOT NULL,
  `series` VARCHAR(4) NULL,
  `monthly_fee` DECIMAL(10,2) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_name` (`school_id`, `school_year_id`, `name`),
  UNIQUE KEY `uq_classes_tenant` (`school_id`, `id`),
  UNIQUE KEY `uq_classes_year` (`school_id`, `school_year_id`, `id`),
  -- سنة فيها أقسام لا تُحذف
  CONSTRAINT `fk_classes_year` FOREIGN KEY (`school_id`, `school_year_id`) REFERENCES `school_years` (`school_id`, `id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subjects` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `name_ar` VARCHAR(100) NOT NULL,
  `name_fr` VARCHAR(100) NULL,
  `max_score` DECIMAL(6,2) NOT NULL DEFAULT 20.00,
  `coefficient` DECIMAL(4,1) NOT NULL DEFAULT 1.0,
  `display_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_subjects_tenant` (`school_id`, `id`),
  CONSTRAINT `fk_subjects_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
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
  PRIMARY KEY (`id`), KEY `idx_plans_level` (`school_id`, `level_code`, `series`),
  CONSTRAINT `fk_plans_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- الأستاذ ↔ المادة ↔ القسم (أستاذ واحد لكل مادة في القسم)
CREATE TABLE `teacher_assignments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `unlocked_until` DATETIME NULL,            -- إذن المدير بالتعديل بعد تاريخ قفل النقاط
  PRIMARY KEY (`id`), UNIQUE KEY `uq_assign_class_subject` (`class_id`, `subject_id`), KEY `idx_assign_teacher` (`school_id`, `employee_id`),
  CONSTRAINT `fk_assign_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assign_class` FOREIGN KEY (`school_id`, `class_id`) REFERENCES `classes` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assign_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  التلاميذ والتسجيل السنوي
-- ---------------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `gender` VARCHAR(10) NOT NULL,
  `birth_date` DATE NULL,
  `national_id` VARCHAR(10) NULL,
  `school_number` BIGINT NOT NULL,
  `photo` VARCHAR(255) NULL,
  -- ولي الأمر الأول والثاني؛ primary_guardian = من تُرسَل إليه رسائل واتساب (1 أو 2)
  `guardian_name` VARCHAR(150) NULL,
  `guardian_relation` VARCHAR(20) NULL,
  `guardian_phone` VARCHAR(15) NULL,
  `guardian2_name` VARCHAR(150) NULL,
  `guardian2_relation` VARCHAR(20) NULL,
  `guardian2_phone` VARCHAR(15) NULL,
  `primary_guardian` TINYINT NOT NULL DEFAULT 1,
  `registration_date` DATE NULL,
  `archived_at` DATETIME NULL,               -- NULL = تلميذ حالي؛ غير ذلك = مؤرشف (غادر)
  `archive_reason` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_tenant` (`school_id`, `id`),
  UNIQUE KEY `uq_students_nid` (`school_id`, `national_id`),
  UNIQUE KEY `uq_students_number` (`school_id`, `school_number`),
  KEY `idx_students_archived` (`school_id`, `archived_at`),
  CONSTRAINT `fk_students_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_students_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_students_guardian` CHECK (`primary_guardian` IN (1, 2))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `school_year_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `monthly_fee` DECIMAL(10,2) NULL,          -- رسوم خاصة لهذه السنة (NULL = رسوم القسم)
  `fee_note` VARCHAR(100) NULL,
  `decision` VARCHAR(10) NULL,               -- قرار نهاية السنة: pass / repeat (NULL = لم يُتخذ)
  `annual_avg` DECIMAL(5,2) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enroll_year` (`student_id`, `school_year_id`),   -- تسجيل واحد لكل تلميذ في السنة
  UNIQUE KEY `uq_enroll_tenant` (`school_id`, `id`),
  KEY `idx_enroll_class` (`class_id`),
  -- حذف التلميذ نهائياً يحذف تسجيلاته، إلا إن كانت لها دفعات (انظر payments)
  CONSTRAINT `fk_enroll_student` FOREIGN KEY (`school_id`, `student_id`) REFERENCES `students` (`school_id`, `id`) ON DELETE CASCADE,
  -- القسم يجب أن يكون من نفس السنة ونفس المدرسة؛ قسم فيه تلاميذ لا يُحذف
  CONSTRAINT `fk_enroll_class` FOREIGN KEY (`school_id`, `school_year_id`, `class_id`) REFERENCES `classes` (`school_id`, `school_year_id`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_enroll_decision` CHECK (`decision` IS NULL OR `decision` IN ('pass', 'repeat'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `results` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `enrollment_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `term` TINYINT NOT NULL,                   -- 1 / 2 / 3
  `exam_type` VARCHAR(20) NOT NULL,          -- فرض1 / فرض2 / امتحان
  `score` DECIMAL(6,2) NOT NULL,
  `note` VARCHAR(255) NULL,
  `updated_by` INT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result` (`enrollment_id`, `subject_id`, `term`, `exam_type`),
  KEY `idx_results_subject` (`school_id`, `subject_id`),
  CONSTRAINT `fk_results_enroll` FOREIGN KEY (`school_id`, `enrollment_id`) REFERENCES `enrollments` (`school_id`, `id`) ON DELETE CASCADE,
  -- مادة لها نقاط لا تُحذف
  CONSTRAINT `fk_results_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_results_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_results_term` CHECK (`term` BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سجل تعديل النقاط: من غيّر أي نقطة، من كم إلى كم، ومتى
CREATE TABLE `grade_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `enrollment_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `term` TINYINT NOT NULL,
  `exam_type` VARCHAR(20) NOT NULL,
  `old_score` DECIMAL(6,2) NULL,
  `new_score` DECIMAL(6,2) NULL,
  `user_id` INT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`), KEY `idx_gl_school` (`school_id`, `id`), KEY `idx_gl_enroll` (`enrollment_id`),
  CONSTRAINT `fk_gl_enroll` FOREIGN KEY (`school_id`, `enrollment_id`) REFERENCES `enrollments` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gl_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `enrollment_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `period` VARCHAR(30) NOT NULL DEFAULT '',
  `status` VARCHAR(10) NOT NULL DEFAULT 'absent',
  `subject_id` INT NULL,
  `note` VARCHAR(255) NULL,
  `recorded_by` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_att_enroll_period` (`enrollment_id`, `date`, `period`),
  KEY `idx_att_date` (`school_id`, `date`, `period`),
  CONSTRAINT `fk_att_enroll` FOREIGN KEY (`school_id`, `enrollment_id`) REFERENCES `enrollments` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_att_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `enrollment_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `period` DATE NOT NULL,
  `fee_type` VARCHAR(20) NOT NULL DEFAULT 'monthly',
  `paid_at` DATE NOT NULL,
  `method` VARCHAR(20) NULL,
  `reference` VARCHAR(60) NULL,
  `note` VARCHAR(255) NULL,
  `created_by` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_payments_enroll_period` (`enrollment_id`, `period`), KEY `idx_payments_school_paid` (`school_id`, `paid_at`),
  -- تلميذ له دفعات لا يُحذف نهائياً: يُؤرشف فقط
  CONSTRAINT `fk_payments_enroll` FOREIGN KEY (`school_id`, `enrollment_id`) REFERENCES `enrollments` (`school_id`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الحصص (2-ب 4): الحصص اليومية، أوقات عدم تفرغ الأساتذة، الساعات الأسبوعية لكل مادة في كل قسم، والحصص الموزعة
CREATE TABLE `tt_periods` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `num` TINYINT NOT NULL,                    -- رقم الحصة في اليوم (1..8) = رمز الغياب s1..s8
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_ttp_num` (`school_id`, `num`),
  CONSTRAINT `fk_ttp_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `tt_unavailable` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `day` TINYINT NOT NULL,                    -- 1 = الاثنين … 7 = الأحد (ISO)
  `num` TINYINT NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_ttu_slot` (`employee_id`, `day`, `num`), KEY `idx_ttu_school` (`school_id`),
  CONSTRAINT `fk_ttu_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `tt_hours` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `hours` TINYINT NOT NULL,                  -- حصص في الأسبوع (0 = لا تُبرمج)
  PRIMARY KEY (`id`), UNIQUE KEY `uq_tth_class_subject` (`class_id`, `subject_id`), KEY `idx_tth_school` (`school_id`),
  CONSTRAINT `fk_tth_class` FOREIGN KEY (`school_id`, `class_id`) REFERENCES `classes` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tth_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `tt_entries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `school_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `day` TINYINT NOT NULL,
  `num` TINYINT NOT NULL,
  `subject_id` INT NOT NULL,
  `employee_id` INT NULL,                    -- الأستاذ وقت التوزيع (من الإسناد)
  `pinned` TINYINT(1) NOT NULL DEFAULT 0,    -- مثبتة: لا يغيّرها المولّد
  PRIMARY KEY (`id`), UNIQUE KEY `uq_tte_class_slot` (`class_id`, `day`, `num`), KEY `idx_tte_teacher` (`school_id`, `employee_id`, `day`, `num`),
  CONSTRAINT `fk_tte_class` FOREIGN KEY (`school_id`, `class_id`) REFERENCES `classes` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tte_subject` FOREIGN KEY (`school_id`, `subject_id`) REFERENCES `subjects` (`school_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tte_employee` FOREIGN KEY (`school_id`, `employee_id`) REFERENCES `employees` (`school_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `roles` (`id`, `name`) VALUES (1, 'admin'), (2, 'observer'), (3, 'accountant'), (4, 'teacher'), (9, 'owner');
INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
  ('platform_name', 'منصة تسيير المدارس'), ('trial_days', '14'), ('registration_open', '1');
-- بعد التنفيذ: ضع setup_key في config.php ثم افتح /setup لإنشاء حساب مالك المنصة.
