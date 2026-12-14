-- Clear Scanner Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.4+ (XAMPP)

CREATE DATABASE IF NOT EXISTS `clear_scanner_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `clear_scanner_db`;

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `reset_token` VARCHAR(64) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documents` (
  `document_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `document_name` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `pdf_filename` VARCHAR(255) DEFAULT NULL,
  `total_pages` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('draft', 'converted', 'archived') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`document_id`),
  INDEX `idx_documents_user` (`user_id`),
  INDEX `idx_documents_created` (`created_at`),
  CONSTRAINT `fk_documents_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_pages` (
  `page_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `document_id` INT UNSIGNED NOT NULL,
  `image_filename` VARCHAR(255) NOT NULL,
  `page_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`page_id`),
  INDEX `idx_pages_document` (`document_id`),
  CONSTRAINT `fk_pages_document`
    FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scanning_history` (
  `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `activity_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  INDEX `idx_history_user` (`user_id`),
  INDEX `idx_history_document` (`document_id`),
  INDEX `idx_history_date` (`activity_date`),
  CONSTRAINT `fk_history_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_document`
    FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_name` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`setting_name`, `setting_value`) VALUES
  ('site_name', 'Clear Scanner'),
  ('max_upload_size_mb', '10'),
  ('allowed_extensions', 'jpg,jpeg,png'),
  ('default_pdf_quality', 'high'),
  ('allow_registration', '1')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`) VALUES
  ('System Admin', 'admin@clearscanner.local', '$2a$12$6yKkYAQu6vbQzM7yIthUCuNkZn19TMq8GOv6oD1LNFoec2Slahti.', 'admin', 'active')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);
