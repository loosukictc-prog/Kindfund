-- ============================================================
-- KINDFUND ERP — Admin System Tables Migration
-- Date: 2026-06-27
-- Safe to re-run: uses CREATE TABLE IF NOT EXISTS
-- ============================================================
USE `kindfund_erp`;

-- Audit Logs (referenced by AuditLogger helper)
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `ip_address`  VARCHAR(45) DEFAULT NULL,
  `user_agent`  VARCHAR(300) DEFAULT NULL,
  `action`      VARCHAR(120) NOT NULL,
  `module`      VARCHAR(80) DEFAULT NULL,
  `record_type` VARCHAR(80) DEFAULT NULL,
  `record_id`   VARCHAR(80) DEFAULT NULL,
  `old_values`  JSON DEFAULT NULL,
  `new_values`  JSON DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_user`    (`user_id`),
  INDEX `idx_audit_module`  (`module`),
  INDEX `idx_audit_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System downtime / incident log
CREATE TABLE IF NOT EXISTS `system_incidents` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_id`  INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `severity`    ENUM('low','medium','high','critical') DEFAULT 'medium',
  `status`      ENUM('open','in_progress','resolved') DEFAULT 'open',
  `started_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `resolved_by` INT UNSIGNED DEFAULT NULL,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_incident_status` (`status`),
  FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`)  REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System backups log
CREATE TABLE IF NOT EXISTS `system_backups` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `label`       VARCHAR(150) NOT NULL,
  `type`        ENUM('manual','auto','pre_update') DEFAULT 'manual',
  `include`     ENUM('db','files','all') DEFAULT 'all',
  `file_path`   VARCHAR(500) DEFAULT NULL,
  `size_bytes`  BIGINT UNSIGNED DEFAULT 0,
  `status`      ENUM('running','completed','failed') DEFAULT 'running',
  `error_msg`   TEXT DEFAULT NULL,
  `triggered_by` INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_backup_created` (`created_at`),
  FOREIGN KEY (`triggered_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backup schedule config (single-row settings)
CREATE TABLE IF NOT EXISTS `system_settings` (
  `key`         VARCHAR(100) NOT NULL PRIMARY KEY,
  `value`       TEXT DEFAULT NULL,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by`  INT UNSIGNED DEFAULT NULL,
  FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bug tracker
CREATE TABLE IF NOT EXISTS `bug_reports` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `title`       VARCHAR(250) NOT NULL,
  `severity`    ENUM('low','medium','high','critical') DEFAULT 'medium',
  `module`      VARCHAR(80) DEFAULT NULL,
  `steps`       TEXT DEFAULT NULL,
  `status`      ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `reported_by` INT UNSIGNED DEFAULT NULL,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_bug_status` (`status`),
  FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default backup schedule settings (idempotent)
INSERT IGNORE INTO `system_settings` (`key`, `value`) VALUES
  ('backup_auto_enabled', '0'),
  ('backup_interval_days', '7'),
  ('backup_time', '02:00'),
  ('backup_retain', '5'),
  ('backup_include', 'all'),
  ('maintenance_mode', '0');
