-- ============================================================
-- Yatta Municipality – Database Updates
-- Run this AFTER database.sql to add new features.
-- Safe to run once on an existing installation.
-- ============================================================

USE `yatta_municipality`;

-- ── Helper procedure: add column only if it doesn't exist ────────────────────
DROP PROCEDURE IF EXISTS `_add_column`;
DELIMITER //
CREATE PROCEDURE `_add_column`(
  IN tbl  VARCHAR(100),
  IN col  VARCHAR(100),
  IN def  TEXT
)
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = tbl
      AND COLUMN_NAME  = col
  ) THEN
    SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', def);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END //
DELIMITER ;

-- ── departments ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `departments` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150)  NOT NULL,
  `description` TEXT          DEFAULT NULL,
  `is_active`   TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Seed default departments ─────────────────────────────────────────────────
INSERT IGNORE INTO `departments` (`id`, `name`, `description`) VALUES
(1,  'دائرة الطرق',         'صيانة الطرق والأرصفة والإشارات'),
(2,  'دائرة المياه',         'شبكات المياه والصرف الصحي'),
(3,  'دائرة الكهرباء',       'شبكات الكهرباء والإضاءة العامة'),
(4,  'دائرة المالية',        'الشؤون المالية والميزانية'),
(5,  'دائرة الهندسة',        'التخطيط والتصاميم والترخيص'),
(6,  'دائرة النظافة',        'النظافة العامة وجمع النفايات'),
(7,  'دائرة الطوارئ',        'الاستجابة للطوارئ'),
(8,  'خدمة العملاء',         'استقبال الشكاوى والاستفسارات'),
(9,  'الإدارة العامة',       'الشؤون الإدارية والموارد البشرية');

-- ── admins: add phone column ─────────────────────────────────────────────────
CALL `_add_column`('admins', 'phone', "VARCHAR(30) DEFAULT NULL AFTER email");

-- ── admins: add department_id FK ─────────────────────────────────────────────
CALL `_add_column`('admins', 'department_id', "INT UNSIGNED DEFAULT NULL");

-- ── admins: expand role ENUM to include manager and viewer ───────────────────
ALTER TABLE `admins`
  MODIFY COLUMN `role`
    ENUM('superadmin','admin','manager','employee','viewer')
    NOT NULL DEFAULT 'employee';

-- ── complaints: add assigned_department_id FK ─────────────────────────────────
CALL `_add_column`('complaints', 'assigned_department_id', "INT UNSIGNED DEFAULT NULL");

-- ── Add FK constraints (ignore if they already exist) ────────────────────────
-- admins.department_id → departments.id
SET @exists = (
  SELECT COUNT(1) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA   = DATABASE()
    AND TABLE_NAME     = 'admins'
    AND CONSTRAINT_NAME = 'fk_admins_department'
);
SET @sql = IF(@exists = 0,
  'ALTER TABLE `admins` ADD CONSTRAINT `fk_admins_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- complaints.assigned_department_id → departments.id
SET @exists = (
  SELECT COUNT(1) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA   = DATABASE()
    AND TABLE_NAME     = 'complaints'
    AND CONSTRAINT_NAME = 'fk_complaints_dept'
);
SET @sql = IF(@exists = 0,
  'ALTER TABLE `complaints` ADD CONSTRAINT `fk_complaints_dept` FOREIGN KEY (`assigned_department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── Clean up helper procedure ─────────────────────────────────────────────────
DROP PROCEDURE IF EXISTS `_add_column`;
