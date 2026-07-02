-- ============================================================
-- KINDFUND ERP & HR MANAGEMENT SYSTEM
-- Complete MySQL Schema v1.1 — Authoritative (57 tables)
-- Generated: 2026-06-19
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+03:00";

CREATE DATABASE IF NOT EXISTS `kindfund_erp`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `kindfund_erp`;

-- ============================================================
-- ORGANIZATION STRUCTURE
-- ============================================================

CREATE TABLE `companies` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `legal_name` VARCHAR(200),
  `registration_number` VARCHAR(100),
  `tax_pin` VARCHAR(50) COMMENT 'KRA PIN',
  `email` VARCHAR(150),
  `phone` VARCHAR(30),
  `address` TEXT,
  `city` VARCHAR(100),
  `country` VARCHAR(100) DEFAULT 'Kenya',
  `logo` VARCHAR(255),
  `website` VARCHAR(255),
  `fiscal_year_start` TINYINT DEFAULT 1 COMMENT 'Month 1-12',
  `currency` VARCHAR(10) DEFAULT 'KES',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `branches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(20) UNIQUE,
  `address` TEXT,
  `city` VARCHAR(100),
  `county` VARCHAR(100),
  `phone` VARCHAR(30),
  `email` VARCHAR(150),
  `manager_id` INT UNSIGNED,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `departments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(20),
  `description` TEXT,
  `head_employee_id` INT UNSIGNED,
  `parent_department_id` INT UNSIGNED,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`branch_id`)  REFERENCES `branches`(`id`)  ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `designations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `cost_centers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(30) UNIQUE,
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- USERS & RBAC
-- ============================================================

CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL UNIQUE,
  `slug` VARCHAR(80) NOT NULL UNIQUE,
  `description` TEXT,
  `is_system` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `module` VARCHAR(80) NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `description` TEXT,
  UNIQUE KEY `module_action` (`module`, `action`)
) ENGINE=InnoDB;

CREATE TABLE `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`)       REFERENCES `roles`(`id`)       ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `employee_id` INT UNSIGNED,
  `role_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'Argon2 hashed',
  `phone` VARCHAR(30),
  `avatar` VARCHAR(255),
  `is_active` TINYINT(1) DEFAULT 1,
  `email_verified_at` TIMESTAMP NULL,
  `last_login_at` TIMESTAMP NULL,
  `last_login_ip` VARCHAR(45),
  `failed_login_attempts` TINYINT DEFAULT 0,
  `locked_until` TIMESTAMP NULL,
  `password_changed_at` TIMESTAMP NULL,
  `must_change_password` TINYINT(1) DEFAULT 0,
  `totp_secret` VARCHAR(255) NULL COMMENT 'TOTP/MFA secret',
  `totp_enabled` TINYINT(1) DEFAULT 0,
  `remember_token` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`role_id`)    REFERENCES `roles`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `password_reset_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `used_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `refresh_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(512) NOT NULL UNIQUE,
  `device_info` VARCHAR(300),
  `ip_address` VARCHAR(45),
  `expires_at` TIMESTAMP NOT NULL,
  `revoked_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- EMPLOYEES
-- ============================================================

CREATE TABLE `employees` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `department_id` INT UNSIGNED,
  `designation_id` INT UNSIGNED,
  `cost_center_id` INT UNSIGNED,
  `employee_number` VARCHAR(50) UNIQUE NOT NULL,
  `first_name` VARCHAR(80) NOT NULL,
  `middle_name` VARCHAR(80),
  `last_name` VARCHAR(80) NOT NULL,
  `gender` ENUM('male','female','other') NOT NULL,
  `date_of_birth` DATE,
  `national_id` VARCHAR(20) UNIQUE,
  `passport_number` VARCHAR(30),
  `kra_pin` VARCHAR(20) COMMENT 'KRA Tax PIN',
  `nssf_number` VARCHAR(20),
  `sha_number` VARCHAR(20) COMMENT 'Social Health Authority',
  `email` VARCHAR(150) UNIQUE,
  `phone` VARCHAR(30),
  `alt_phone` VARCHAR(30),
  `address` TEXT,
  `city` VARCHAR(100),
  `county` VARCHAR(100),
  `country` VARCHAR(100) DEFAULT 'Kenya',
  `avatar` VARCHAR(255),
  `employment_type` ENUM('full_time','part_time','contract','intern','volunteer') DEFAULT 'full_time',
  `employment_status` ENUM('active','inactive','suspended','terminated','resigned','retired') DEFAULT 'active',
  `hire_date` DATE NOT NULL,
  `confirmation_date` DATE,
  `termination_date` DATE,
  `termination_reason` TEXT,
  `reporting_manager_id` INT UNSIGNED,
  `probation_end_date` DATE,
  `work_location` ENUM('office','remote','hybrid','field') DEFAULT 'office',
  `marital_status` ENUM('single','married','divorced','widowed') DEFAULT 'single',
  `nationality` VARCHAR(80) DEFAULT 'Kenyan',
  `religion` VARCHAR(80),
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`)     REFERENCES `companies`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`branch_id`)      REFERENCES `branches`(`id`)     ON DELETE SET NULL,
  FOREIGN KEY (`department_id`)  REFERENCES `departments`(`id`)  ON DELETE SET NULL,
  FOREIGN KEY (`designation_id`) REFERENCES `designations`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `employee_bank_accounts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `bank_name` VARCHAR(150) NOT NULL,
  `bank_code` VARCHAR(20),
  `branch_name` VARCHAR(150),
  `account_name` VARCHAR(150) NOT NULL,
  `account_number` VARCHAR(50) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `employee_documents` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `document_type` VARCHAR(80) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT UNSIGNED,
  `mime_type` VARCHAR(100),
  `expiry_date` DATE NULL,
  `uploaded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `employee_emergency_contacts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `relationship` VARCHAR(80),
  `phone` VARCHAR(30) NOT NULL,
  `alt_phone` VARCHAR(30),
  `address` TEXT,
  `is_primary` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `employee_contracts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `contract_type` VARCHAR(80) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE,
  `is_renewable` TINYINT(1) DEFAULT 0,
  `file_path` VARCHAR(500),
  `signed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- PAYROLL
-- ============================================================

CREATE TABLE `salary_grades` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `min_salary` DECIMAL(14,2) NOT NULL,
  `max_salary` DECIMAL(14,2) NOT NULL,
  `currency` VARCHAR(10) DEFAULT 'KES',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `salary_structures` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `basic_salary` DECIMAL(14,2) NOT NULL,
  `house_allowance` DECIMAL(14,2) DEFAULT 0,
  `transport_allowance` DECIMAL(14,2) DEFAULT 0,
  `medical_allowance` DECIMAL(14,2) DEFAULT 0,
  `other_allowances` DECIMAL(14,2) DEFAULT 0,
  `other_allowances_desc` VARCHAR(255),
  `effective_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `currency` VARCHAR(10) DEFAULT 'KES',
  `salary_grade_id` INT UNSIGNED,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `payroll_periods` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `period_month` TINYINT NOT NULL,
  `period_year` SMALLINT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `payment_date` DATE,
  `status` ENUM('draft','processing','approved','paid','locked') DEFAULT 'draft',
  `approved_by` INT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_payroll_period` (`company_id`, `period_month`, `period_year`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `payslips` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `payroll_period_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `basic_salary` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `house_allowance` DECIMAL(14,2) DEFAULT 0,
  `transport_allowance` DECIMAL(14,2) DEFAULT 0,
  `medical_allowance` DECIMAL(14,2) DEFAULT 0,
  `other_allowances` DECIMAL(14,2) DEFAULT 0,
  `gross_pay` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `paye` DECIMAL(14,2) DEFAULT 0 COMMENT 'Income Tax',
  `nssf_employee` DECIMAL(14,2) DEFAULT 0,
  `nssf_employer` DECIMAL(14,2) DEFAULT 0,
  `sha_employee` DECIMAL(14,2) DEFAULT 0,
  `sha_employer` DECIMAL(14,2) DEFAULT 0,
  `housing_levy_employee` DECIMAL(14,2) DEFAULT 0,
  `housing_levy_employer` DECIMAL(14,2) DEFAULT 0,
  `loan_deduction` DECIMAL(14,2) DEFAULT 0,
  `other_deductions` DECIMAL(14,2) DEFAULT 0,
  `total_deductions` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `net_pay` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `personal_relief` DECIMAL(14,2) DEFAULT 2400 COMMENT 'KRA monthly personal relief',
  `insurance_relief` DECIMAL(14,2) DEFAULT 0,
  `working_days` TINYINT DEFAULT 22,
  `days_worked` TINYINT DEFAULT 22,
  `status` ENUM('draft','approved','paid') DEFAULT 'draft',
  `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `paid_at` TIMESTAMP NULL,
  FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`employee_id`)       REFERENCES `employees`(`id`)       ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `tax_brackets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `effective_from` DATE NOT NULL,
  `effective_to` DATE NULL,
  `min_income` DECIMAL(14,2) NOT NULL,
  `max_income` DECIMAL(14,2) NULL COMMENT 'NULL = unlimited',
  `rate` DECIMAL(5,2) NOT NULL COMMENT 'Percentage e.g. 10.00',
  `is_active` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `statutory_rates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `type` ENUM('nssf','sha','housing_levy') NOT NULL,
  `employee_rate` DECIMAL(5,4) NOT NULL,
  `employer_rate` DECIMAL(5,4) NOT NULL,
  `min_contribution` DECIMAL(10,2) DEFAULT 0,
  `max_contribution` DECIMAL(10,2) NULL,
  `effective_from` DATE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `employee_loans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `balance` DECIMAL(14,2) NOT NULL,
  `monthly_deduction` DECIMAL(14,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE,
  `purpose` VARCHAR(255),
  `status` ENUM('active','completed','written_off') DEFAULT 'active',
  `approved_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- LEAVE MANAGEMENT
-- ============================================================

CREATE TABLE `leave_types` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(20),
  `days_allowed` DECIMAL(5,1) NOT NULL,
  `carry_forward` TINYINT(1) DEFAULT 0,
  `max_carry_forward_days` DECIMAL(5,1) DEFAULT 0,
  `is_paid` TINYINT(1) DEFAULT 1,
  `requires_document` TINYINT(1) DEFAULT 0,
  `gender_specific` ENUM('all','male','female') DEFAULT 'all',
  `accrual_type` ENUM('annual','monthly','none') DEFAULT 'annual',
  `color` VARCHAR(10) DEFAULT '#3B82F6',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `leave_balances` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `leave_type_id` INT UNSIGNED NOT NULL,
  `year` SMALLINT NOT NULL,
  `entitled_days` DECIMAL(5,1) NOT NULL,
  `used_days` DECIMAL(5,1) DEFAULT 0,
  `pending_days` DECIMAL(5,1) DEFAULT 0,
  `carried_forward` DECIMAL(5,1) DEFAULT 0,
  `balance_days` DECIMAL(5,1) GENERATED ALWAYS AS (entitled_days + carried_forward - used_days) STORED,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `emp_leave_year` (`employee_id`, `leave_type_id`, `year`),
  FOREIGN KEY (`employee_id`)   REFERENCES `employees`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `leave_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `leave_type_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `days_requested` DECIMAL(5,1) NOT NULL,
  `half_day` TINYINT(1) DEFAULT 0,
  `reason` TEXT,
  `document_path` VARCHAR(500),
  `status` ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by` INT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `rejection_reason` TEXT,
  `acting_employee_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`)   REFERENCES `employees`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `public_holidays` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `date` DATE NOT NULL,
  `is_recurring` TINYINT(1) DEFAULT 1,
  `description` TEXT,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ATTENDANCE
-- ============================================================

CREATE TABLE `shifts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `grace_minutes` TINYINT DEFAULT 10,
  `break_minutes` TINYINT DEFAULT 60,
  `is_overnight` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `attendance_records` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED NOT NULL,
  `shift_id` INT UNSIGNED,
  `attendance_date` DATE NOT NULL,
  `clock_in` DATETIME,
  `clock_out` DATETIME,
  `clock_in_lat` DECIMAL(10,8),
  `clock_in_lng` DECIMAL(11,8),
  `clock_out_lat` DECIMAL(10,8),
  `clock_out_lng` DECIMAL(11,8),
  `hours_worked` DECIMAL(5,2) GENERATED ALWAYS AS (
    CASE WHEN clock_out IS NOT NULL AND clock_in IS NOT NULL
    THEN TIMESTAMPDIFF(MINUTE, clock_in, clock_out)/60.0 ELSE 0 END
  ) STORED,
  `overtime_hours` DECIMAL(5,2) DEFAULT 0,
  `status` ENUM('present','absent','half_day','late','on_leave','holiday') DEFAULT 'present',
  `source` ENUM('manual','mobile','biometric','web') DEFAULT 'web',
  `notes` TEXT,
  `adjusted_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `emp_date` (`employee_id`, `attendance_date`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- CHILDREN'S HOMES
-- ============================================================

CREATE TABLE `homes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(20) UNIQUE,
  `address` TEXT,
  `city` VARCHAR(100),
  `county` VARCHAR(100),
  `phone` VARCHAR(30),
  `email` VARCHAR(150),
  `capacity` SMALLINT,
  `manager_id` INT UNSIGNED,
  `monthly_budget` DECIMAL(14,2) DEFAULT NULL COMMENT 'Monthly operating budget',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`branch_id`)  REFERENCES `branches`(`id`)  ON DELETE SET NULL,
  FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `children` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `home_id` INT UNSIGNED NOT NULL,
  `company_id` INT UNSIGNED NOT NULL,
  `child_number` VARCHAR(30) UNIQUE NOT NULL,
  `first_name` VARCHAR(80) NOT NULL,
  `middle_name` VARCHAR(80),
  `last_name` VARCHAR(80) NOT NULL,
  `preferred_name` VARCHAR(80),
  `gender` ENUM('male','female') NOT NULL,
  `date_of_birth` DATE,
  `estimated_age` TINYINT,
  `birth_certificate_number` VARCHAR(80),
  `national_id` VARCHAR(20),
  `admission_date` DATE NOT NULL,
  `admission_reason` TEXT,
  `status` ENUM('active','discharged','transferred','deceased','reintegrated') DEFAULT 'active',
  `discharge_date` DATE NULL,
  `discharge_reason` TEXT,
  `birth_county` VARCHAR(100),
  `nationality` VARCHAR(80) DEFAULT 'Kenyan',
  `religion` VARCHAR(80),
  `tribe` VARCHAR(80),
  `language` VARCHAR(80),
  `medical_conditions` TEXT,
  `disability` TINYINT(1) DEFAULT 0,
  `disability_description` TEXT,
  `hiv_status` ENUM('negative','positive','unknown','not_tested') DEFAULT 'unknown' COMMENT 'Highly restricted',
  `blood_group` VARCHAR(10),
  `photo` VARCHAR(255),
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`home_id`)    REFERENCES `homes`(`id`)     ON DELETE RESTRICT,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `child_guardians` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `child_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `relationship` VARCHAR(80),
  `gender` ENUM('male','female','other') DEFAULT 'female',
  `national_id` VARCHAR(30),
  `phone` VARCHAR(30),
  `alt_phone` VARCHAR(30),
  `email` VARCHAR(150),
  `address` TEXT,
  `occupation` VARCHAR(100),
  `is_primary` TINYINT(1) DEFAULT 1,
  `consent_given` TINYINT(1) DEFAULT 0,
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`child_id`) REFERENCES `children`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `child_medical_records` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `child_id` INT UNSIGNED NOT NULL,
  `record_date` DATE NOT NULL,
  `type` ENUM('checkup','vaccination','illness','surgery','medication','other') DEFAULT 'checkup',
  `diagnosis` VARCHAR(255),
  `treatment` TEXT,
  `doctor_name` VARCHAR(150),
  `hospital` VARCHAR(150),
  `cost` DECIMAL(10,2) DEFAULT 0,
  `follow_up_date` DATE,
  `prescription` TEXT,
  `notes` TEXT,
  `document_path` VARCHAR(500),
  `recorded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`child_id`) REFERENCES `children`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `child_case_notes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `child_id` INT UNSIGNED NOT NULL,
  `category` ENUM('welfare','behavior','education','medical','family','legal','other') DEFAULT 'welfare',
  `note` TEXT NOT NULL,
  `note_date` DATE NOT NULL,
  `is_confidential` TINYINT(1) DEFAULT 0,
  `recorded_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`child_id`) REFERENCES `children`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- HOME MANAGEMENT SUBSYSTEMS
-- ============================================================

CREATE TABLE `home_financials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(8) DEFAULT 'KES',
  `entry_date` DATE DEFAULT NULL,
  `type` ENUM('income','expenditure','adjustment') DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `home_assets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `value` DECIMAL(12,2) DEFAULT 0.00,
  `purchased_at` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `home_vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id` INT UNSIGNED NOT NULL,
  `make` VARCHAR(100) DEFAULT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `registration` VARCHAR(80) DEFAULT NULL,
  `value` DECIMAL(12,2) DEFAULT 0.00,
  `purchased_at` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `home_food_programs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `home_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `status` ENUM('active','inactive','completed') DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`home_id`),
  FOREIGN KEY (`home_id`) REFERENCES `homes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- EDUCATION
-- ============================================================

CREATE TABLE `schools` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `knec_code` VARCHAR(30),
  `type` ENUM('nursery','primary','secondary','vocational','college','university') DEFAULT 'primary',
  `address` TEXT,
  `city` VARCHAR(100),
  `county` VARCHAR(100),
  `phone` VARCHAR(30),
  `email` VARCHAR(150),
  `contact_person` VARCHAR(150),
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `school_terms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `year` SMALLINT NOT NULL,
  `term_number` TINYINT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  UNIQUE KEY `uq_school_term` (`company_id`, `year`, `term_number`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `child_enrollments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `child_id` INT UNSIGNED NOT NULL,
  `school_id` INT UNSIGNED NOT NULL,
  `class_name` VARCHAR(80) NOT NULL,
  `admission_number` VARCHAR(50),
  `enrollment_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `is_current` TINYINT(1) DEFAULT 1,
  `performance_notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`child_id`)  REFERENCES `children`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)  ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `school_fee_payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `child_id` INT UNSIGNED NOT NULL,
  `school_id` INT UNSIGNED NOT NULL,
  `school_term_id` INT UNSIGNED,
  `enrollment_id` INT UNSIGNED,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `due_date` DATE,
  `payment_method` ENUM('cheque','bank_transfer','mpesa','cash') DEFAULT 'bank_transfer',
  `receipt_number` VARCHAR(100),
  `receipt_path` VARCHAR(500),
  `purpose` VARCHAR(200) COMMENT 'tuition, uniform, books, etc.',
  `status` ENUM('pending','paid','overdue','partial') DEFAULT 'pending',
  `balance` DECIMAL(10,2) DEFAULT 0,
  `approved_by` INT UNSIGNED,
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`child_id`)  REFERENCES `children`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)  ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- RECRUITMENT
-- ============================================================

CREATE TABLE `job_postings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `department_id` INT UNSIGNED,
  `designation_id` INT UNSIGNED,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `requirements` TEXT,
  `employment_type` ENUM('full_time','part_time','contract','intern','volunteer') DEFAULT 'full_time',
  `vacancies` TINYINT DEFAULT 1,
  `salary_min` DECIMAL(12,2),
  `salary_max` DECIMAL(12,2),
  `deadline` DATE,
  `status` ENUM('draft','published','closed','filled') DEFAULT 'draft',
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `job_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `job_posting_id` INT UNSIGNED NOT NULL,
  `applicant_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30),
  `cv_path` VARCHAR(500),
  `cover_letter_path` VARCHAR(500),
  `stage` ENUM('applied','shortlisted','interview','offer','hired','rejected') DEFAULT 'applied',
  `rejection_reason` TEXT,
  `interview_date` DATETIME NULL,
  `interview_notes` TEXT,
  `score` TINYINT COMMENT '0-100',
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_job_application` (`job_posting_id`, `email`),
  FOREIGN KEY (`job_posting_id`) REFERENCES `job_postings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- EXPENSES
-- ============================================================

CREATE TABLE `expense_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(20),
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `expense_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED,
  `employee_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED,
  `cost_center_id` INT UNSIGNED,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT,
  `amount` DECIMAL(12,2) NOT NULL,
  `currency` VARCHAR(10) DEFAULT 'KES',
  `expense_date` DATE NOT NULL,
  `receipt_path` VARCHAR(500),
  `status` ENUM('draft','submitted','approved','rejected','paid') DEFAULT 'draft',
  `approved_by` INT UNSIGNED,
  `approved_at` TIMESTAMP NULL,
  `paid_at` TIMESTAMP NULL,
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`)  REFERENCES `companies`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB;


COMMIT;


-- ============================================================
-- SEED: Roles & default company/branch (safe to import via phpMyAdmin)
-- Users are NOT seeded here — run: php setup.php
-- ============================================================

INSERT IGNORE INTO `roles` (`name`, `slug`, `description`, `is_system`) VALUES
  ('Super Admin',     'super_admin',     'Full system administrator with all permissions',             1),
  ('Director',        'director',        'Senior leadership, oversees all homes and approvals',        1),
  ('Home Manager',    'home_manager',    'Manages a single children''s home',                          1),
  ('Finance Officer', 'finance_officer', 'Payroll processing and expense approvals',                   1),
  ('HR Admin',        'hr_admin',        'Human resources records management',                          1),
  ('HR Manager',      'hr_manager',      'HR operations manager',                                       1),
  ('Payroll Officer', 'payroll_officer', 'Runs and reviews payroll periods',                            1),
  ('Auditor',         'auditor',         'Read-only compliance and audit access',                       1),
  ('IT Admin',        'it_admin',        'System configuration and user support',                       1);

INSERT IGNORE INTO `companies`
  (`id`, `name`, `legal_name`, `email`, `phone`, `city`, `country`, `currency`, `is_active`)
VALUES
  (1, 'Kindfund', 'Kindfund Children Fund', 'admin@kindfund.org', '+254000000000', 'Nairobi', 'Kenya', 'KES', 1);

INSERT IGNORE INTO `branches`
  (`id`, `company_id`, `name`, `code`, `city`, `is_active`)
VALUES
  (1, 1, 'Head Office', 'HO', 'Nairobi', 1);

-- ⚠ Run: php setup.php  to create the Super Admin account
