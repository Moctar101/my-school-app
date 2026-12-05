-- ترقية المرحلة 1 (الإصدارات 5 و6 و7) — بديل يدوي من phpMyAdmin فقط.
-- عادةً لا حاجة لها: App\Core\Migrator ينفذها تلقائياً عند أول زيارة بعد رفع الملفات.
-- خذ نسخة احتياطية (Export) قبل التشغيل. شغّلها مرة واحدة.

-- v5: سجل تعديل النقاط
CREATE TABLE IF NOT EXISTS `grade_log` (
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

-- v6: غياب بلا تكرار (يبقى أحدث سجل، والمحذوف يُنسخ إلى attendance_duplicates_backup)
UPDATE `attendance_students` SET `period` = '' WHERE `period` IS NULL;
ALTER TABLE `attendance_students` MODIFY `period` VARCHAR(30) NOT NULL DEFAULT '';
CREATE TABLE IF NOT EXISTS `attendance_duplicates_backup` LIKE `attendance_students`;
CREATE TEMPORARY TABLE `_att_dupes` AS
  SELECT a.id FROM `attendance_students` a JOIN `attendance_students` b
    ON b.student_id = a.student_id AND b.date = a.date AND b.period = a.period AND b.id > a.id;
INSERT IGNORE INTO `attendance_duplicates_backup` SELECT * FROM `attendance_students` WHERE id IN (SELECT id FROM `_att_dupes`);
DELETE FROM `attendance_students` WHERE id IN (SELECT id FROM `_att_dupes`);
DROP TEMPORARY TABLE `_att_dupes`;
ALTER TABLE `attendance_students` ADD UNIQUE KEY `uq_att_student_period` (`student_id`, `date`, `period`);

-- v7: تجربة 14 يوماً (إن بقيت على الافتراضي القديم 30)
UPDATE `settings` SET `setting_value` = '14' WHERE `school_id` = 0 AND `setting_key` = 'trial_days' AND `setting_value` = '30';
