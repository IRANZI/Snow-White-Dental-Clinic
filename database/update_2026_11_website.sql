-- SNOW WHITE DENTAL CLINIC - website update (November 2026)
-- Feedback / testimonials, announcements + subscribers, partners & insurances,
-- service cases, gallery videos, new motto. Run once in phpMyAdmin (SQL tab) on the
-- existing database. Safe to run again.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_posts (
  post_id       INT AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200) NOT NULL,
  body          TEXT NOT NULL,
  image         VARCHAR(255) NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at  DATETIME NULL,
  emailed_at    DATETIME NULL,
  emailed_count INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_subscribers (
  subscriber_id INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL UNIQUE,
  token         CHAR(32) NOT NULL,
  status        ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_feedback (
  feedback_id   INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150) NOT NULL,
  email         VARCHAR(150) NULL,
  service_id    INT NULL,
  rating        TINYINT NULL,
  message       TEXT NOT NULL,
  status        ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  user_id       INT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at   DATETIME NULL,
  KEY idx_feedback_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_partners (
  partner_id    INT AUTO_INCREMENT PRIMARY KEY,
  partner_name  VARCHAR(150) NOT NULL,
  partner_type  VARCHAR(40)  NOT NULL DEFAULT 'Insurance',
  logo          VARCHAR(255) NULL,
  website       VARCHAR(255) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_service_cases (
  case_id       INT AUTO_INCREMENT PRIMARY KEY,
  service_id    INT NOT NULL,
  title         VARCHAR(200) NOT NULL,
  description   TEXT NULL,
  before_image  VARCHAR(255) NULL,
  after_image   VARCHAR(255) NULL,
  photo_consent TINYINT(1) NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_case_service (service_id, is_active),
  CONSTRAINT fk_cases_service FOREIGN KEY (service_id) REFERENCES tbl_services(service_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- new admin menus for the Administrator (role 1); feedback also for Customer Support (role 8)
INSERT IGNORE INTO tbl_menus (role_id, menu_name, menu_link, menu_icon, menu_group, sort_order) VALUES
  (1, 'Patient Feedback', 'feedback', 'typcn typcn-star-outline', 'Communication', 62),
  (8, 'Patient Feedback', 'feedback', 'typcn typcn-star-outline', 'Communication', 62),
  (1, 'Announcements', 'posts', 'typcn typcn-news', 'Clinic', 71),
  (1, 'Partners & Insurances', 'partners', 'typcn typcn-briefcase', 'Clinic', 71);

-- new motto, as written on the logo
UPDATE tbl_settings SET setting_value = 'CREATE YOUR CONFIDENCE' WHERE setting_key = 'tagline';

-- gallery: photos and videos. Kept last: on a second run it only says "Duplicate column name 'media_type'",
-- which is harmless.
ALTER TABLE tbl_gallery ADD COLUMN media_type VARCHAR(10) NOT NULL DEFAULT 'image' AFTER file_path;
