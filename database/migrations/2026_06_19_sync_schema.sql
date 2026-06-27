-- ============================================================
-- KINDFUND ERP — Schema Sync Migration
-- Date: 2026-06-19
-- Run this file once against kindfund_erp to bring the live
-- database in sync with all code changes made to date.
-- Safe to re-run: uses IF NOT EXISTS / column checks.
-- ============================================================

USE `kindfund_erp`;

-- ============================================================
-- 1. HOME-RELATED TABLES (from earlier migration - idempotent)
-- ============================================================

CREATE TABLE IF NOT EXISTS `home_financials` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id`    INT UNSIGNED NOT NULL,
  `amount`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency`   VARCHAR(8) DEFAULT 'KES',
  `entry_date` DATE DEFAULT NULL,
  `type`       ENUM('income','expenditure','adjustment') DEFAULT NULL,
  `notes`      TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `home_assets` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id`      INT UNSIGNED NOT NULL,
  `name`         VARCHAR(191) NOT NULL,
  `value`        DECIMAL(12,2) DEFAULT 0.00,
  `purchased_at` DATE DEFAULT NULL,
  `notes`        TEXT DEFAULT NULL,
  `created_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `home_vehicles` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id`      INT UNSIGNED NOT NULL,
  `make`         VARCHAR(100) DEFAULT NULL,
  `model`        VARCHAR(100) DEFAULT NULL,
  `registration` VARCHAR(80) DEFAULT NULL,
  `value`        DECIMAL(12,2) DEFAULT 0.00,
  `purchased_at` DATE DEFAULT NULL,
  `notes`        TEXT DEFAULT NULL,
  `created_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `home_food_programs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id`     INT UNSIGNED NOT NULL,
  `name`        VARCHAR(191) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `start_date`  DATE DEFAULT NULL,
  `end_date`    DATE DEFAULT NULL,
  `status`      ENUM('active','inactive','completed') DEFAULT 'active',
  `created_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 2. homes.monthly_budget — referenced in DashboardController
--    and ReportController::homePerformance()
-- ============================================================

ALTER TABLE `homes`
  ADD COLUMN IF NOT EXISTS `monthly_budget` DECIMAL(14,2) DEFAULT NULL
    COMMENT 'Monthly operating budget for this home';

-- ============================================================
-- 3. alerts table — referenced in ReportController::alerts()
--    and manager/director dashboards
-- ============================================================

CREATE TABLE IF NOT EXISTS `alerts` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `home_id`    INT UNSIGNED DEFAULT NULL,
  `level`      ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
  `title`      VARCHAR(200) NOT NULL,
  `message`    TEXT DEFAULT NULL,
  `type`       VARCHAR(80) DEFAULT NULL,
  `is_read`    TINYINT(1) DEFAULT 0,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  INDEX (`home_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 4. donors + donations — referenced in ReportController::donorInsights()
-- ============================================================

CREATE TABLE IF NOT EXISTS `donors` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(150) DEFAULT NULL,
  `phone`      VARCHAR(30)  DEFAULT NULL,
  `address`    TEXT         DEFAULT NULL,
  `type`       ENUM('individual','organisation','government','ngo') DEFAULT 'individual',
  `is_active`  TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `donations` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `donor_id`   INT UNSIGNED NOT NULL,
  `home_id`    INT UNSIGNED DEFAULT NULL,
  `amount`     DECIMAL(14,2) NOT NULL,
  `currency`   VARCHAR(10) DEFAULT 'KES',
  `purpose`    VARCHAR(255) DEFAULT NULL,
  `received_at` DATE NOT NULL,
  `reference`  VARCHAR(100) DEFAULT NULL,
  `notes`      TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`donor_id`)   REFERENCES `donors`(`id`)    ON DELETE RESTRICT,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. budgets — referenced in MonthlyReportService::collectData()
-- ============================================================

CREATE TABLE IF NOT EXISTS `budgets` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id`  INT UNSIGNED NOT NULL,
  `home_id`     INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(150) NOT NULL,
  `amount`      DECIMAL(14,2) NOT NULL DEFAULT 0,
  `period_month` TINYINT DEFAULT NULL,
  `period_year`  SMALLINT DEFAULT NULL,
  `status`      ENUM('draft','approved','active','closed') DEFAULT 'draft',
  `notes`       TEXT DEFAULT NULL,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 6. payments — referenced in MonthlyReportService::collectData()
-- ============================================================

CREATE TABLE IF NOT EXISTS `payments` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id`  INT UNSIGNED NOT NULL,
  `home_id`     INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(200) DEFAULT NULL,
  `amount`      DECIMAL(12,2) NOT NULL DEFAULT 0,
  `currency`    VARCHAR(10) DEFAULT 'KES',
  `payment_method` ENUM('cash','cheque','bank_transfer','mpesa') DEFAULT 'bank_transfer',
  `reference`   VARCHAR(100) DEFAULT NULL,
  `status`      ENUM('pending','completed','failed','reversed') DEFAULT 'pending',
  `paid_by`     INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 7. maintenance_requests — referenced in MonthlyReportService
-- ============================================================

CREATE TABLE IF NOT EXISTS `maintenance_requests` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id`  INT UNSIGNED NOT NULL,
  `home_id`     INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `priority`    ENUM('low','medium','high','critical') DEFAULT 'medium',
  `status`      ENUM('open','in_progress','completed','cancelled') DEFAULT 'open',
  `cost`        DECIMAL(10,2) DEFAULT 0,
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 8. proposals — referenced in MonthlyReportService::collectData()
-- ============================================================

CREATE TABLE IF NOT EXISTS `proposals` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id`       INT UNSIGNED NOT NULL,
  `home_id`          INT UNSIGNED DEFAULT NULL,
  `title`            VARCHAR(200) NOT NULL,
  `description`      TEXT DEFAULT NULL,
  `funding_requested` DECIMAL(14,2) DEFAULT 0,
  `status`           ENUM('draft','submitted','approved','rejected','funded') DEFAULT 'draft',
  `submitted_by`     INT UNSIGNED DEFAULT NULL,
  `submitted_at`     TIMESTAMP NULL DEFAULT NULL,
  `reviewed_by`      INT UNSIGNED DEFAULT NULL,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 9. Missing unique constraints identified in audit
--    MariaDB-compatible: wrapped in stored procedure to check
--    if index already exists before adding.
-- ============================================================

-- Prevent duplicate payroll periods per company+month+year
SET @exists = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payroll_periods'
  AND INDEX_NAME = 'uq_payroll_period');
SET @sql = IF(@exists = 0,
  'ALTER TABLE `payroll_periods` ADD UNIQUE KEY `uq_payroll_period` (`company_id`, `period_month`, `period_year`)',
  'SELECT ''uq_payroll_period already exists'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Prevent duplicate school terms per company+year+term_number
SET @exists = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'school_terms'
  AND INDEX_NAME = 'uq_school_term');
SET @sql = IF(@exists = 0,
  'ALTER TABLE `school_terms` ADD UNIQUE KEY `uq_school_term` (`company_id`, `year`, `term_number`)',
  'SELECT ''uq_school_term already exists'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Prevent duplicate job applications (same applicant, same job)
SET @exists = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'job_applications'
  AND INDEX_NAME = 'uq_job_application');
SET @sql = IF(@exists = 0,
  'ALTER TABLE `job_applications` ADD UNIQUE KEY `uq_job_application` (`job_posting_id`, `email`)',
  'SELECT ''uq_job_application already exists'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 10. finance_officer role — ensure it exists
-- ============================================================

INSERT IGNORE INTO `roles` (`name`, `slug`, `description`, `is_system`)
VALUES ('Finance Officer', 'finance_officer', 'Financial validation and expense approvals', 1);

-- ============================================================
-- END OF MIGRATION
-- ============================================================
