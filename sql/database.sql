-- ============================================================
-- Yatta Municipality WhatsApp Complaint System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS `yatta_municipality`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `yatta_municipality`;

-- -------------------------------------------------------
-- Table: admins
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150)     NOT NULL,
  `username`   VARCHAR(80)      NOT NULL UNIQUE,
  `password`   VARCHAR(255)     NOT NULL,
  `email`      VARCHAR(180)     NOT NULL UNIQUE,
  `role`       ENUM('superadmin','admin','employee') NOT NULL DEFAULT 'employee',
  `department` VARCHAR(150)     DEFAULT NULL,
  `is_active`  TINYINT(1)       NOT NULL DEFAULT 1,
  `last_login` DATETIME         DEFAULT NULL,
  `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: categories
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: complaints
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `complaints` (
  `id`                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `complaint_number`    VARCHAR(30)     NOT NULL UNIQUE,
  `citizen_name`        VARCHAR(150)    NOT NULL,
  `phone`               VARCHAR(30)     NOT NULL,
  `whatsapp_number`     VARCHAR(30)     DEFAULT NULL,
  `complaint_text`      TEXT            NOT NULL,
  `category_id`         INT UNSIGNED    DEFAULT NULL,
  `priority`            ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status`              ENUM('new','in_progress','resolved','rejected') NOT NULL DEFAULT 'new',
  `assigned_department` VARCHAR(150)    DEFAULT NULL,
  `assigned_to`         INT UNSIGNED    DEFAULT NULL,
  `employee_notes`      TEXT            DEFAULT NULL,
  `source`              ENUM('whatsapp','web','phone','walk-in') NOT NULL DEFAULT 'web',
  `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status`   (`status`),
  KEY `idx_priority` (`priority`),
  KEY `idx_category` (`category_id`),
  KEY `idx_created`  (`created_at`),
  CONSTRAINT `fk_complaints_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_complaints_admin`
    FOREIGN KEY (`assigned_to`)  REFERENCES `admins`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: replies
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `replies` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `admin_id`     INT UNSIGNED DEFAULT NULL,
  `message`      TEXT         NOT NULL,
  `sent_via`     ENUM('internal','whatsapp','sms') NOT NULL DEFAULT 'internal',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaint` (`complaint_id`),
  CONSTRAINT `fk_replies_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_replies_admin`
    FOREIGN KEY (`admin_id`)     REFERENCES `admins`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: settings
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT         DEFAULT NULL,
  `updated_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: activity_logs
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `admin_id`    INT UNSIGNED  DEFAULT NULL,
  `action`      VARCHAR(100)  NOT NULL,
  `description` TEXT          DEFAULT NULL,
  `entity_type` VARCHAR(60)   DEFAULT NULL,
  `entity_id`   INT UNSIGNED  DEFAULT NULL,
  `ip_address`  VARCHAR(45)   DEFAULT NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin`  (`admin_id`),
  KEY `idx_action` (`action`),
  CONSTRAINT `fk_logs_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default categories
INSERT INTO `categories` (`name`, `description`) VALUES
('طرق وأرصفة',   'مشاكل تتعلق بالطرق والأرصفة والحفريات'),
('مياه وصرف صحي','انقطاع المياه وتسربات الشبكة'),
('كهرباء',       'انقطاع الكهرباء وأعطال الشبكة'),
('إضاءة',        'أعطال إضاءة الشوارع والحدائق'),
('نظافة وصحة',   'شكاوى النفايات والحاويات والصرف الصحي'),
('إنشاءات',      'مخالفات البناء وأعمال الحفر غير المرخصة'),
('بيئة',         'التلوث والقضايا البيئية'),
('طوارئ',        'حالات الطوارئ التي تتطلب تدخلاً فورياً'),
('أخرى',         'شكاوى متنوعة لا تنتمي لفئة محددة');

-- Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name',          'نظام شكاوى بلدية يطا'),
('site_email',         'info@yatta-municipality.ps'),
('site_phone',         '+970-2-XXX-XXXX'),
('whatsapp_enabled',   '0'),
('whatsapp_token',     ''),
('whatsapp_phone_id',  ''),
('items_per_page',     '20'),
('auto_classify',      '1'),
('maintenance_mode',   '0');

-- Default superadmin  (password: Admin@1234)
INSERT INTO `admins` (`name`, `username`, `password`, `email`, `role`) VALUES
('مدير النظام', 'admin',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin@yatta-municipality.ps', 'superadmin');

-- Sample complaints
INSERT INTO `complaints`
  (`complaint_number`,`citizen_name`,`phone`,`whatsapp_number`,`complaint_text`,`category_id`,`priority`,`status`,`assigned_department`,`source`)
VALUES
('YTM-20240101-0001','أحمد محمد','0599111222','0599111222','حفرة كبيرة في شارع المدرسة تسبب خطراً على السيارات والمشاة',1,'high','new','دائرة الطرق','whatsapp'),
('YTM-20240101-0002','فاطمة علي','0598333444',NULL,'انقطاع المياه عن الحي منذ يومين',2,'urgent','in_progress','دائرة المياه','web'),
('YTM-20240101-0003','محمود خليل','0597555666','0597555666','عطل في إنارة الشارع الرئيسي منذ أسبوع',4,'medium','resolved','دائرة الكهرباء','whatsapp'),
('YTM-20240101-0004','سمير نصر','0596777888','0596777888','نفايات متراكمة قرب المدرسة منذ ثلاثة أيام',5,'high','new','دائرة النظافة','whatsapp'),
('YTM-20240101-0005','ليلى حسن','0595999000',NULL,'بناء مخالف يقام دون ترخيص في الحي',6,'medium','rejected','دائرة التنظيم','web');
