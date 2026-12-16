-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `seawork_db`
--




--
-- Table structure for table `iadmins`
--

DROP TABLE IF EXISTS `iadmins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iadmins` (
  `admin_id` int(100) NOT NULL AUTO_INCREMENT,
  `username` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `perm_applications` tinyint(1) DEFAULT 1,
  `perm_users` tinyint(1) DEFAULT 1,
  `perm_companies` tinyint(1) DEFAULT 1,
  `perm_jobs` tinyint(1) DEFAULT 1,
  `perm_posts` tinyint(1) DEFAULT 1,
  `perm_export_backup` tinyint(1) DEFAULT 1,
  `perm_admins` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iannouncements`
--

DROP TABLE IF EXISTS `iannouncements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iannouncements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT '',
  `content` text NOT NULL,
  `badge_text` varchar(100) DEFAULT '',
  `bg_color` varchar(50) DEFAULT '#ffffff',
  `text_color` varchar(50) DEFAULT '#1e293b',
  `button_text` varchar(100) DEFAULT '',
  `button_url` varchar(255) DEFAULT '',
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iapplications`
--

DROP TABLE IF EXISTS `iapplications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iapplications` (
  `app_id` int(100) NOT NULL AUTO_INCREMENT,
  `applicant_name` varchar(100) NOT NULL,
  `applicant_email` varchar(100) NOT NULL,
  `applicant_experience` varchar(255) NOT NULL,
  `applicant_message` varchar(255) NOT NULL,
  `cv` varchar(255) NOT NULL,
  `user_id` int(100) NOT NULL,
  `job_id` int(100) NOT NULL,
  `owner_admin_id` int DEFAULT NULL,
  `manager_notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`app_id`),
  KEY `user_id` (`user_id`),
  KEY `job_id` (`job_id`),
  KEY `idx_iapplications_user_job` (`user_id`,`job_id`),
  CONSTRAINT `iapplications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `iuesrs` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `iapplications_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `ijobs` (`job_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iemployers`
--

DROP TABLE IF EXISTS `iemployers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iemployers` (
  `employer_id` int(100) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(100) NOT NULL,
  `industry` varchar(255) NOT NULL,
  `company_email` varchar(255) NOT NULL,
  `job_title` varchar(100) NOT NULL,
  `job_requiremnt` varchar(255) NOT NULL,
  `salary_range` varchar(200) NOT NULL,
  `company_phone` varchar(30) NOT NULL,
  `official_document` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`employer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `ijobs`
--

DROP TABLE IF EXISTS `ijobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ijobs` (
  `job_id` int(100) NOT NULL AUTO_INCREMENT,
  `job_title` varchar(150) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `salary` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `employer_id` int(100) NOT NULL,
  `description` text DEFAULT NULL,
  `owner_admin_id` int DEFAULT NULL,
  PRIMARY KEY (`job_id`),
  KEY `employer_id` (`employer_id`),
  CONSTRAINT `ijobs_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `iemployers` (`employer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iposts`
--

DROP TABLE IF EXISTS `iposts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iposts` (
  `post_id` int(100) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `author` int(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_visible` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`post_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iuesrs`
--

DROP TABLE IF EXISTS `iuesrs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iuesrs` (
  `user_id` int(100) NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password` varchar(255) NOT NULL,
  `gender` varchar(30) NOT NULL,
  `age` varchar(30) NOT NULL,
  `cv` varchar(1000) NOT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `test_results` text DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Dumping routines for database 'seawork_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-09-08 11:47:07

-- Compatibility extensions (also maintained as a versioned migration).
-- MariaDB 10.4+; take a backup and apply once to a non-production/staging database.
-- Additive only: no rows or tables are dropped. Safe to re-run.
ALTER TABLE iuesrs MODIFY COLUMN email VARCHAR(254) NOT NULL;
ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(255) DEFAULT NULL;
ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS test_results TEXT DEFAULT NULL;
ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL;
ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL;
ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL;
ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS manager_notes TEXT DEFAULT NULL;

-- Preserve historical applications; deliberately not a unique constraint.
CREATE INDEX IF NOT EXISTS idx_iapplications_user_job ON iapplications (user_id, job_id);

-- Accounting tables used by modules/accounting_module.php and export_center.php.
CREATE TABLE IF NOT EXISTS acc_accounts (
    account_id INT NOT NULL AUTO_INCREMENT,
    account_code VARCHAR(32) NOT NULL,
    account_name VARCHAR(255) NOT NULL,
    account_type ENUM('asset','liability','equity','revenue','expense') NOT NULL,
    parent_id INT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (account_id),
    UNIQUE KEY uq_acc_accounts_code (account_code),
    KEY idx_acc_accounts_parent (parent_id),
    CONSTRAINT fk_acc_accounts_parent FOREIGN KEY (parent_id) REFERENCES acc_accounts(account_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acc_journal_entries (
    entry_id INT NOT NULL AUTO_INCREMENT,
    entry_number VARCHAR(32) NOT NULL,
    entry_date DATE NOT NULL,
    description TEXT NOT NULL,
    total_debit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft','posted','void') NOT NULL DEFAULT 'draft',
    reference_type VARCHAR(50) DEFAULT NULL,
    reference_id INT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (entry_id),
    UNIQUE KEY uq_acc_journal_entry_number (entry_number),
    KEY idx_acc_journal_entry_date_status (entry_date, status),
    KEY idx_acc_journal_reference (reference_type, reference_id),
    KEY idx_acc_journal_created_by (created_by),
    CONSTRAINT fk_acc_journal_created_by FOREIGN KEY (created_by) REFERENCES iadmins(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acc_journal_entry_details (
    detail_id INT NOT NULL AUTO_INCREMENT,
    entry_id INT NOT NULL,
    account_id INT NOT NULL,
    debit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    credit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    line_description TEXT DEFAULT NULL,
    PRIMARY KEY (detail_id),
    KEY idx_acc_details_entry (entry_id),
    KEY idx_acc_details_account (account_id),
    CONSTRAINT fk_acc_details_entry FOREIGN KEY (entry_id) REFERENCES acc_journal_entries(entry_id) ON DELETE CASCADE,
    CONSTRAINT fk_acc_details_account FOREIGN KEY (account_id) REFERENCES acc_accounts(account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acc_attachments (
    attachment_id INT NOT NULL AUTO_INCREMENT,
    entry_id INT NOT NULL,
    file_path VARCHAR(1000) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attachment_id),
    KEY idx_acc_attachments_entry (entry_id),
    CONSTRAINT fk_acc_attachments_entry FOREIGN KEY (entry_id) REFERENCES acc_journal_entries(entry_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id BIGINT NOT NULL AUTO_INCREMENT,
    admin_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (audit_id),
    KEY idx_audit_logs_admin_date (admin_id, created_at),
    CONSTRAINT fk_audit_logs_admin FOREIGN KEY (admin_id) REFERENCES iadmins(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Required by the payroll-to-ledger integration. Insert only if the account code is absent.
INSERT INTO acc_accounts (account_code, account_name, account_type, description)
SELECT '5010', 'مصروفات الرواتب والأجور', 'expense', 'حساب أساسي لربط مسيرات الرواتب'
WHERE NOT EXISTS (SELECT 1 FROM acc_accounts WHERE account_code = '5010');
INSERT INTO acc_accounts (account_code, account_name, account_type, description)
SELECT '2010', 'مستحقات الرواتب والأجور', 'liability', 'حساب أساسي لربط مسيرات الرواتب'
WHERE NOT EXISTS (SELECT 1 FROM acc_accounts WHERE account_code = '2010');
INSERT INTO acc_accounts (account_code, account_name, account_type, description)
SELECT '5040', 'استقطاعات وخصومات العاملين', 'liability', 'حساب اختياري لخصومات مسيرات الرواتب'
WHERE NOT EXISTS (SELECT 1 FROM acc_accounts WHERE account_code = '5040');

-- HR tables and columns are defined from the statements in modules/hr_module.php.
CREATE TABLE IF NOT EXISTS hr_employees (
    employee_id INT NOT NULL AUTO_INCREMENT,
    employee_number VARCHAR(32) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(254) DEFAULT NULL,
    job_title VARCHAR(150) NOT NULL,
    department VARCHAR(150) NOT NULL DEFAULT 'الإدارة العامة',
    hire_date DATE DEFAULT NULL,
    basic_salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    work_system ENUM('full_time','part_time','shift','remote') NOT NULL DEFAULT 'full_time',
    working_days_per_month TINYINT UNSIGNED NOT NULL DEFAULT 30,
    status ENUM('active','on_leave','terminated') NOT NULL DEFAULT 'active',
    notes TEXT DEFAULT NULL,
    document_path VARCHAR(1000) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (employee_id),
    UNIQUE KEY uq_hr_employees_number (employee_number),
    KEY idx_hr_employees_status_department (status, department)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hr_attendance (
    attendance_id INT NOT NULL AUTO_INCREMENT,
    employee_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present','absent','paid_leave','unpaid_leave','late','half_day') NOT NULL DEFAULT 'absent',
    time_in TIME DEFAULT NULL,
    time_out TIME DEFAULT NULL,
    delay_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    recorded_by_type VARCHAR(20) NOT NULL DEFAULT 'admin',
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attendance_id),
    UNIQUE KEY uq_hr_attendance_employee_date (employee_id, attendance_date),
    KEY idx_hr_attendance_date_status (attendance_date, status),
    CONSTRAINT fk_hr_attendance_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(employee_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hr_salary_policies (
    policy_id INT NOT NULL AUTO_INCREMENT,
    absent_deduction_days DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    late_penalty_hourly_rate DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    overtime_multiplier DECIMAL(6,2) NOT NULL DEFAULT 1.50,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (policy_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO hr_salary_policies (policy_id) SELECT 1 WHERE NOT EXISTS (SELECT 1 FROM hr_salary_policies);

CREATE TABLE IF NOT EXISTS hr_payroll (
    payroll_id INT NOT NULL AUTO_INCREMENT,
    month_year CHAR(7) NOT NULL,
    total_gross DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_deductions DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_bonuses DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_net DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft','approved','paid') NOT NULL DEFAULT 'draft',
    approved_by INT DEFAULT NULL,
    journal_entry_id INT DEFAULT NULL,
    payment_date DATE DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (payroll_id),
    UNIQUE KEY uq_hr_payroll_month (month_year),
    KEY idx_hr_payroll_status (status),
    KEY idx_hr_payroll_approved_by (approved_by),
    CONSTRAINT fk_hr_payroll_approved_by FOREIGN KEY (approved_by) REFERENCES iadmins(admin_id) ON DELETE SET NULL,
    CONSTRAINT fk_hr_payroll_journal FOREIGN KEY (journal_entry_id) REFERENCES acc_journal_entries(entry_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hr_payroll_details (
    payroll_detail_id INT NOT NULL AUTO_INCREMENT,
    payroll_id INT NOT NULL,
    employee_id INT NOT NULL,
    basic_salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    daily_rate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    working_days_month SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    present_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    absent_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    deduction_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    bonus_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    allowances DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    PRIMARY KEY (payroll_detail_id),
    UNIQUE KEY uq_hr_payroll_detail_employee (payroll_id, employee_id),
    KEY idx_hr_payroll_details_employee (employee_id),
    CONSTRAINT fk_hr_payroll_details_payroll FOREIGN KEY (payroll_id) REFERENCES hr_payroll(payroll_id) ON DELETE CASCADE,
    CONSTRAINT fk_hr_payroll_details_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Google OpenID Connect identity links; never store a Google password or token.
CREATE TABLE IF NOT EXISTS google_identities (
    identity_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    provider VARCHAR(20) NOT NULL DEFAULT 'google',
    subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    email VARCHAR(254) NOT NULL,
    linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (identity_id),
    UNIQUE KEY uq_google_provider_subject (provider, subject),
    UNIQUE KEY uq_google_user_provider (user_id, provider),
    CONSTRAINT fk_google_identity_user FOREIGN KEY (user_id) REFERENCES iuesrs(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
