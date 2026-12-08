-- =====================================================================
--  Tea Collection Management System
--  MySQL / MariaDB schema and seed data
--
--  Import through phpMyAdmin (XAMPP) or:
--    mysql -u root -p < database/tea_collection_mysql.sql
--
--  Default administrator:
--    username: admin
--    password: Admin@123   (change immediately after first login)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `tea_collection_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `tea_collection_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `deductions`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `tea_quality`;
DROP TABLE IF EXISTS `tea_collections`;
DROP TABLE IF EXISTS `farmers`;
DROP TABLE IF EXISTS `collection_centers`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Users and access control
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(50)  NOT NULL,
    `email`         VARCHAR(120) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name`     VARCHAR(120) NOT NULL,
    `role`          ENUM('admin','clerk','accountant') NOT NULL DEFAULT 'clerk',
    `phone`         VARCHAR(20)  NULL,
    `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `last_login`    DATETIME     NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Collection centres
-- ---------------------------------------------------------------------
CREATE TABLE `collection_centers` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `center_code`     VARCHAR(30)  NOT NULL,
    `center_name`     VARCHAR(120) NOT NULL,
    `location`        VARCHAR(150) NULL,
    `clerk_in_charge` VARCHAR(120) NULL,
    `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_centers_code` (`center_code`),
    KEY `idx_centers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Farmers
-- ---------------------------------------------------------------------
CREATE TABLE `farmers` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_code`         VARCHAR(30)  NOT NULL,
    `full_name`           VARCHAR(120) NOT NULL,
    `national_id`         VARCHAR(30)  NULL,
    `phone`               VARCHAR(20)  NULL,
    `gender`              ENUM('male','female','other') NULL,
    `village`             VARCHAR(150) NULL,
    `collection_center_id` INT UNSIGNED NULL,
    `date_registered`     DATE         NOT NULL,
    `status`              ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_by`          INT UNSIGNED NULL,
    `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_farmers_code` (`farmer_code`),
    KEY `idx_farmers_center` (`collection_center_id`),
    KEY `idx_farmers_status` (`status`),
    KEY `idx_farmers_name` (`full_name`),
    CONSTRAINT `fk_farmers_center` FOREIGN KEY (`collection_center_id`)
        REFERENCES `collection_centers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_farmers_creator` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Daily green-leaf collections
-- ---------------------------------------------------------------------
CREATE TABLE `tea_collections` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id`           INT UNSIGNED NOT NULL,
    `collection_center_id` INT UNSIGNED NULL,
    `collection_date`     DATE         NOT NULL,
    `collection_time`     TIME         NULL,
    `quantity_kg`         DECIMAL(10,2) NOT NULL,
    `rate_per_kg`         DECIMAL(10,2) NOT NULL,
    `gross_amount`        DECIMAL(12,2) NOT NULL,
    `quality_grade`       VARCHAR(2)   NULL,
    `remarks`             TEXT         NULL,
    `status`              ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    `recorded_by`         INT UNSIGNED NULL,
    `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_collections_farmer` (`farmer_id`),
    KEY `idx_collections_center` (`collection_center_id`),
    KEY `idx_collections_date` (`collection_date`),
    KEY `idx_collections_status` (`status`),
    CONSTRAINT `fk_collections_farmer` FOREIGN KEY (`farmer_id`)
        REFERENCES `farmers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_collections_center` FOREIGN KEY (`collection_center_id`)
        REFERENCES `collection_centers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_collections_recorder` FOREIGN KEY (`recorded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_collections_quantity` CHECK (`quantity_kg` > 0),
    CONSTRAINT `chk_collections_rate` CHECK (`rate_per_kg` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Quality inspection (one record per delivery)
-- ---------------------------------------------------------------------
CREATE TABLE `tea_quality` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `collection_id`     INT UNSIGNED NOT NULL,
    `farmer_id`         INT UNSIGNED NOT NULL,
    `quality_status`    ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    `grade`             VARCHAR(2)   NULL,
    `moisture_percent`  DECIMAL(5,2) NULL,
    `leaf_quality_notes` TEXT        NULL,
    `deduction_reason`  TEXT         NULL,
    `inspected_by`      INT UNSIGNED NULL,
    `inspection_date`   DATE         NULL,
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_quality_collection` (`collection_id`),
    KEY `idx_quality_farmer` (`farmer_id`),
    KEY `idx_quality_status` (`quality_status`),
    CONSTRAINT `fk_quality_collection` FOREIGN KEY (`collection_id`)
        REFERENCES `tea_collections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_quality_farmer` FOREIGN KEY (`farmer_id`)
        REFERENCES `farmers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_quality_inspector` FOREIGN KEY (`inspected_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_quality_moisture` CHECK (`moisture_percent` IS NULL OR (`moisture_percent` >= 0 AND `moisture_percent` <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Farmer payments
-- ---------------------------------------------------------------------
CREATE TABLE `payments` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id`        INT UNSIGNED NOT NULL,
    `period_start`     DATE         NOT NULL,
    `period_end`       DATE         NOT NULL,
    `total_kg`         DECIMAL(10,2) NOT NULL DEFAULT 0,
    `gross_amount`     DECIMAL(12,2) NOT NULL DEFAULT 0,
    `total_deductions` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `net_payable`      DECIMAL(12,2) NOT NULL DEFAULT 0,
    `amount_paid`      DECIMAL(12,2) NOT NULL,
    `balance`          DECIMAL(12,2) NOT NULL DEFAULT 0,
    `payment_date`     DATE         NOT NULL,
    `method`           ENUM('cash','mpesa','bank','cheque') NOT NULL DEFAULT 'cash',
    `reference`        VARCHAR(100) NULL,
    `notes`            TEXT         NULL,
    `recorded_by`      INT UNSIGNED NULL,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_payments_farmer` (`farmer_id`),
    KEY `idx_payments_date` (`payment_date`),
    KEY `idx_payments_period` (`period_start`, `period_end`),
    CONSTRAINT `fk_payments_farmer` FOREIGN KEY (`farmer_id`)
        REFERENCES `farmers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_recorder` FOREIGN KEY (`recorded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_payments_amount` CHECK (`amount_paid` > 0),
    CONSTRAINT `chk_payments_period` CHECK (`period_end` >= `period_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Deductions (optionally applied to a payment)
-- ---------------------------------------------------------------------
CREATE TABLE `deductions` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id`      INT UNSIGNED NOT NULL,
    `deduction_date` DATE         NOT NULL,
    `deduction_type` ENUM('transport','fertilizer','loan','other') NOT NULL DEFAULT 'other',
    `amount`         DECIMAL(12,2) NOT NULL,
    `description`    VARCHAR(255) NOT NULL,
    `payment_id`     INT UNSIGNED NULL,
    `recorded_by`    INT UNSIGNED NULL,
    `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_deductions_farmer` (`farmer_id`),
    KEY `idx_deductions_date` (`deduction_date`),
    KEY `idx_deductions_payment` (`payment_id`),
    CONSTRAINT `fk_deductions_farmer` FOREIGN KEY (`farmer_id`)
        REFERENCES `farmers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_deductions_payment` FOREIGN KEY (`payment_id`)
        REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_deductions_recorder` FOREIGN KEY (`recorded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_deductions_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Activity audit trail
-- ---------------------------------------------------------------------
CREATE TABLE `activity_logs` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NULL,
    `action`     VARCHAR(50)  NOT NULL,
    `module`     VARCHAR(50)  NOT NULL,
    `details`    TEXT         NULL,
    `ip_address` VARCHAR(45)  NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_user` (`user_id`),
    KEY `idx_logs_created` (`created_at`),
    KEY `idx_logs_module` (`module`),
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- System settings
-- ---------------------------------------------------------------------
CREATE TABLE `system_settings` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key`   VARCHAR(60) NOT NULL,
    `setting_value` TEXT        NULL,
    `updated_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Seed data: administrator and settings only (no fake business data).
-- =====================================================================
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `role`, `status`) VALUES
('admin', 'admin@teacollection.local',
 '$2b$10$SVhm/Y8ApZA6LMjnNiBOf.64hezkajUPzV5WzGUG2rapPnNWvE2U2',
 'System Administrator', 'admin', 'active');

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('system_name',      'Tea Collection Management System'),
('cooperative_name', 'Green Leaf Tea Cooperative'),
('address',          'Kericho, Kenya'),
('phone',            '+254 700 000 000'),
('email',            'info@greenleaftea.co.ke'),
('currency',         'KES'),
('default_rate',     '25.00'),
('logo',             ''),
('receipt_footer',   'Thank you for your continued service to the cooperative.');
