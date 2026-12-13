-- SNOW WHITE DENTAL CLINIC - MIS
-- Database schema (MySQL / MariaDB, utf8mb4). Run once: database/install.php does it for you.
-- No money anywhere: no prices, invoices, payments, insurance or rewards.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------
-- Organisation: company -> sites
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_company (
  comp_id     INT AUTO_INCREMENT PRIMARY KEY,
  comp_name   VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_sites (
  site_id     INT AUTO_INCREMENT PRIMARY KEY,
  comp_id     INT NOT NULL,
  site_name   VARCHAR(150) NOT NULL,
  latitude    DECIMAL(10,7) NULL,
  longitude   DECIMAL(10,7) NULL,
  CONSTRAINT fk_sites_company FOREIGN KEY (comp_id) REFERENCES tbl_company(comp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Roles, menus (a role may open a page only if it has that menu) and users
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_role (
  role_id     INT AUTO_INCREMENT PRIMARY KEY,
  role_name   VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_menus (
  menu_id     INT AUTO_INCREMENT PRIMARY KEY,
  role_id     INT NOT NULL,
  menu_name   VARCHAR(100) NOT NULL,
  menu_link   VARCHAR(100) NOT NULL,           -- route this menu opens, e.g. "requests"
  menu_icon   VARCHAR(60)  NOT NULL DEFAULT 'typcn typcn-document',
  menu_group  VARCHAR(60)  NOT NULL DEFAULT 'Main',
  sort_order  INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_role_link (role_id, menu_link),
  CONSTRAINT fk_menus_role FOREIGN KEY (role_id) REFERENCES tbl_role(role_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_users (
  user_id         INT AUTO_INCREMENT PRIMARY KEY,
  user_names      VARCHAR(150) NOT NULL,
  user_email      VARCHAR(150) NOT NULL UNIQUE,
  user_phone      VARCHAR(30)  NULL,
  role_id         INT NOT NULL,
  site_id         INT NOT NULL,
  password        VARCHAR(255) NOT NULL,
  user_photo      VARCHAR(255) NULL,
  language        VARCHAR(5)   NOT NULL DEFAULT 'en',
  email_verified  TINYINT(1)   NOT NULL DEFAULT 0,
  phone_verified  TINYINT(1)   NOT NULL DEFAULT 0,
  last_login      DATETIME     NULL,
  regdate         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status          ENUM('active','inactive','deleted') NOT NULL DEFAULT 'active',
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES tbl_role(role_id),
  CONSTRAINT fk_users_site FOREIGN KEY (site_id) REFERENCES tbl_sites(site_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- one-time links: email verification and password reset (only the hash is stored)
CREATE TABLE IF NOT EXISTS tbl_tokens (
  token_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  purpose     ENUM('verify','reset') NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  KEY idx_token (token_hash),
  CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_login_attempts (
  attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(150) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY idx_attempt (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Clinic content (editable by the Administrator, never hard-coded)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_settings (
  setting_key   VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_gallery (
  gallery_id    INT AUTO_INCREMENT PRIMARY KEY,
  file_path     VARCHAR(255) NOT NULL,              -- uploads/gallery/... file, or the YouTube video id
  media_type    VARCHAR(10)  NOT NULL DEFAULT 'image',  -- image | video (uploaded MP4/WebM) | youtube
  caption       VARCHAR(200) NULL,
  display_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- announcements / news shown on the home page and emailed to subscribers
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

-- visitors who subscribed to announcements (token = their unsubscribe link)
CREATE TABLE IF NOT EXISTS tbl_subscribers (
  subscriber_id INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL UNIQUE,
  token         CHAR(32) NOT NULL,
  status        ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- feedback from visitors and patients; the Administrator publishes the ones shown as testimonials
CREATE TABLE IF NOT EXISTS tbl_feedback (
  feedback_id   INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150) NOT NULL,
  email         VARCHAR(150) NULL,
  service_id    INT NULL,
  rating        TINYINT NULL,                       -- 1 to 5 stars
  message       TEXT NOT NULL,
  status        ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  user_id       INT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at   DATETIME NULL,
  KEY idx_feedback_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- partners and insurances in the website footer (only active ones are shown)
CREATE TABLE IF NOT EXISTS tbl_partners (
  partner_id    INT AUTO_INCREMENT PRIMARY KEY,
  partner_name  VARCHAR(150) NOT NULL,
  partner_type  VARCHAR(40)  NOT NULL DEFAULT 'Insurance',
  logo          VARCHAR(255) NULL,
  website       VARCHAR(255) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_clinic_hours (
  day_of_week TINYINT PRIMARY KEY,                  -- 1 = Monday ... 7 = Sunday
  open_time   TIME NULL,
  close_time  TIME NULL,
  is_closed   TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- messages sent from the public Contact form by visitors who have no account
CREATE TABLE IF NOT EXISTS tbl_enquiries (
  enquiry_id  INT AUTO_INCREMENT PRIMARY KEY,
  full_name   VARCHAR(150) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  phone       VARCHAR(30)  NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Services, patients, dentists
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_services (
  service_id     INT AUTO_INCREMENT PRIMARY KEY,
  service_name   VARCHAR(120) NOT NULL,
  category       VARCHAR(80)  NOT NULL,
  description    TEXT NULL,
  duration_min   INT NOT NULL DEFAULT 45,
  image          VARCHAR(255) NULL,
  display_order  INT NOT NULL DEFAULT 0,
  is_pediatric   TINYINT(1) NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- cases the clinic treated, shown on the service page and next to the booking form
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

CREATE TABLE IF NOT EXISTS tbl_patients (
  patient_id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id             INT NOT NULL UNIQUE,
  patient_no          VARCHAR(20) NOT NULL UNIQUE,  -- PAT-0001
  date_of_birth       DATE NULL,
  gender              ENUM('male','female','other') NULL,
  address             VARCHAR(255) NULL,
  city                VARCHAR(100) NULL,
  emergency_name      VARCHAR(150) NULL,
  emergency_phone     VARCHAR(30)  NULL,
  medical_conditions  TEXT NULL,
  allergies           TEXT NULL,
  consent_at          DATETIME NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_patients_user FOREIGN KEY (user_id) REFERENCES tbl_users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- staff profile for every non-patient account (dentists have the clinical fields filled)
CREATE TABLE IF NOT EXISTS tbl_staff (
  staff_id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL UNIQUE,
  employee_no     VARCHAR(30) NULL,
  job_title       VARCHAR(100) NULL,
  hire_date       DATE NULL,
  staff_status    ENUM('active','on_leave','inactive') NOT NULL DEFAULT 'active',
  is_dentist      TINYINT(1) NOT NULL DEFAULT 0,
  specialisation  VARCHAR(150) NULL,
  licence_no      VARCHAR(60)  NULL,
  bio             TEXT NULL,
  show_public     TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES tbl_users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_dentist_services (
  staff_id    INT NOT NULL,
  service_id  INT NOT NULL,
  PRIMARY KEY (staff_id, service_id),
  CONSTRAINT fk_ds_staff FOREIGN KEY (staff_id) REFERENCES tbl_staff(staff_id) ON DELETE CASCADE,
  CONSTRAINT fk_ds_service FOREIGN KEY (service_id) REFERENCES tbl_services(service_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_schedules (
  schedule_id    INT AUTO_INCREMENT PRIMARY KEY,
  staff_id       INT NOT NULL,
  day_of_week    TINYINT NOT NULL,                  -- 1 = Monday ... 7 = Sunday
  start_time     TIME NOT NULL,
  end_time       TIME NOT NULL,
  slot_interval  INT NOT NULL DEFAULT 15,
  UNIQUE KEY uq_staff_day (staff_id, day_of_week),
  CONSTRAINT fk_sched_staff FOREIGN KEY (staff_id) REFERENCES tbl_staff(staff_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- leave and blocked days per dentist
CREATE TABLE IF NOT EXISTS tbl_blocked_days (
  block_id    INT AUTO_INCREMENT PRIMARY KEY,
  staff_id    INT NOT NULL,
  block_date  DATE NOT NULL,
  reason      VARCHAR(200) NULL,
  UNIQUE KEY uq_block (staff_id, block_date),
  CONSTRAINT fk_block_staff FOREIGN KEY (staff_id) REFERENCES tbl_staff(staff_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Appointments: a request (pending, no dentist) until the Administrator allocates it
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_appointments (
  appointment_id     INT AUTO_INCREMENT PRIMARY KEY,
  site_id            INT NOT NULL,
  patient_id         INT NOT NULL,
  service_id         INT NOT NULL,
  dentist_id         INT NULL,                       -- tbl_staff.staff_id; required once confirmed
  -- what the patient first asked for: never edited
  requested_date     DATE NOT NULL,
  preferred_window   ENUM('morning','afternoon','any') NOT NULL DEFAULT 'any',
  alternative_date   DATE NULL,
  reason             TEXT NULL,
  for_dependant_name VARCHAR(150) NULL,
  for_dependant_age  TINYINT NULL,
  -- the allocated visit
  appointment_date   DATE NULL,
  appointment_time   TIME NULL,
  end_time           TIME NULL,
  status             ENUM('pending','confirmed','reschedule_requested','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  proposed_date      DATE NULL,                      -- a time offered while reschedule_requested
  proposed_time      TIME NULL,
  reschedule_by      ENUM('patient','dentist','admin') NULL,
  reschedule_reason  TEXT NULL,
  admin_note         TEXT NULL,
  override_reason    TEXT NULL,
  cancel_reason      TEXT NULL,
  cancelled_by       INT NULL,
  created_by         INT NOT NULL,
  reviewed_by        INT NULL,
  reviewed_at        DATETIME NULL,
  allocated_by       INT NULL,
  allocated_at       DATETIME NULL,
  confirmed_at       DATETIME NULL,
  started_at         DATETIME NULL,
  completed_at       DATETIME NULL,
  cancelled_at       DATETIME NULL,
  reminder_sent_at   DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_overlap (dentist_id, appointment_date, appointment_time),
  KEY idx_status (status, created_at),
  CONSTRAINT fk_appt_site FOREIGN KEY (site_id) REFERENCES tbl_sites(site_id),
  CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES tbl_services(service_id),
  CONSTRAINT fk_appt_dentist FOREIGN KEY (dentist_id) REFERENCES tbl_staff(staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Clinical side
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_dental_records (
  record_id           INT AUTO_INCREMENT PRIMARY KEY,
  patient_id          INT NOT NULL,
  dentist_id          INT NOT NULL,
  appointment_id      INT NULL,
  record_type         ENUM('examination','treatment','prescription','xray','progress') NOT NULL,
  title               VARCHAR(200) NOT NULL,
  findings            TEXT NULL,
  diagnosis           TEXT NULL,
  treatment_plan      TEXT NULL,
  prescription        TEXT NULL,
  teeth               VARCHAR(120) NULL,
  follow_up_date      DATE NULL,
  record_date         DATE NOT NULL,
  visible_to_patient  TINYINT(1) NOT NULL DEFAULT 0,
  version             INT NOT NULL DEFAULT 1,
  replaced_record_id  INT NULL,                     -- the version this one corrects
  is_current          TINYINT(1) NOT NULL DEFAULT 1,
  created_by          INT NOT NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rec_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_rec_dentist FOREIGN KEY (dentist_id) REFERENCES tbl_staff(staff_id),
  CONSTRAINT fk_rec_appt FOREIGN KEY (appointment_id) REFERENCES tbl_appointments(appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_documents (
  document_id   INT AUTO_INCREMENT PRIMARY KEY,
  patient_id    INT NOT NULL,
  record_id     INT NULL,
  uploaded_by   INT NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name   VARCHAR(100) NOT NULL,              -- file lives in /storage/documents, never public
  mime_type     VARCHAR(100) NOT NULL,
  file_size     INT NOT NULL,
  access_level  ENUM('private','clinic','patient') NOT NULL DEFAULT 'clinic',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doc_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_doc_record FOREIGN KEY (record_id) REFERENCES tbl_dental_records(record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_followups (
  followup_id  INT AUTO_INCREMENT PRIMARY KEY,
  patient_id   INT NOT NULL,
  record_id    INT NOT NULL,
  due_date     DATE NOT NULL,
  status       ENUM('open','done') NOT NULL DEFAULT 'open',
  note         VARCHAR(255) NULL,
  done_by      INT NULL,
  done_at      DATETIME NULL,
  CONSTRAINT fk_fu_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_fu_record FOREIGN KEY (record_id) REFERENCES tbl_dental_records(record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Medicines: categories, units, the medicine list, and assignment to patients
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_categories (
  category_id    INT AUTO_INCREMENT PRIMARY KEY,
  category_name  VARCHAR(100) NOT NULL UNIQUE,
  description    VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_units (
  unit_id    INT AUTO_INCREMENT PRIMARY KEY,
  unit_name  VARCHAR(60) NOT NULL UNIQUE,
  unit_abbr  VARCHAR(15) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_medicines (
  medicine_id    INT AUTO_INCREMENT PRIMARY KEY,
  medicine_name  VARCHAR(150) NOT NULL,
  category_id    INT NOT NULL,
  unit_id        INT NOT NULL,
  strength       VARCHAR(60) NULL,
  description    VARCHAR(255) NULL,
  stock_qty      DECIMAL(10,2) NOT NULL DEFAULT 0,
  reorder_level  DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_med_category FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id),
  CONSTRAINT fk_med_unit FOREIGN KEY (unit_id) REFERENCES tbl_units(unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- a medicine given to a patient (by a dentist during a visit, or by the Administrator)
CREATE TABLE IF NOT EXISTS tbl_assignment (
  assignment_id   INT AUTO_INCREMENT PRIMARY KEY,
  medicine_id     INT NOT NULL,
  patient_id      INT NOT NULL,
  appointment_id  INT NULL,
  assigned_by     INT NOT NULL,
  quantity        DECIMAL(10,2) NOT NULL,
  dosage          VARCHAR(100) NULL,
  frequency       VARCHAR(100) NULL,
  duration_days   INT NULL,
  instructions    VARCHAR(255) NULL,
  assigned_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_asg_medicine FOREIGN KEY (medicine_id) REFERENCES tbl_medicines(medicine_id),
  CONSTRAINT fk_asg_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_asg_appt FOREIGN KEY (appointment_id) REFERENCES tbl_appointments(appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- stock received (keeps tbl_medicines.stock_qty explainable)
CREATE TABLE IF NOT EXISTS tbl_stock_in (
  stock_in_id  INT AUTO_INCREMENT PRIMARY KEY,
  medicine_id  INT NOT NULL,
  purchase_id  INT NULL,
  quantity     DECIMAL(10,2) NOT NULL,
  batch_no     VARCHAR(60) NULL,
  expiry_date  DATE NULL,
  source       ENUM('purchase','opening','adjustment','return') NOT NULL DEFAULT 'purchase',
  note         VARCHAR(255) NULL,
  received_by  INT NOT NULL,
  received_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_si_medicine FOREIGN KEY (medicine_id) REFERENCES tbl_medicines(medicine_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Communication and audit
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,
  title           VARCHAR(200) NOT NULL,
  body            TEXT NULL,
  link            VARCHAR(255) NULL,
  is_read         TINYINT(1) NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_read (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- one thread per patient; staff messages have from_clinic = 1
CREATE TABLE IF NOT EXISTS tbl_messages (
  message_id   INT AUTO_INCREMENT PRIMARY KEY,
  patient_id   INT NOT NULL,
  sender_id    INT NOT NULL,
  from_clinic  TINYINT(1) NOT NULL DEFAULT 0,
  body         TEXT NOT NULL,
  is_read      TINYINT(1) NOT NULL DEFAULT 0,      -- read by the other side
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_thread (patient_id, created_at),
  CONSTRAINT fk_msg_patient FOREIGN KEY (patient_id) REFERENCES tbl_patients(patient_id),
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES tbl_users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- append-only: the application never updates or deletes rows here
CREATE TABLE IF NOT EXISTS tbl_audit_logs (
  log_id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NULL,
  action         VARCHAR(80) NOT NULL,
  resource_type  VARCHAR(60) NULL,
  resource_id    INT NULL,
  details        TEXT NULL,
  ip_address     VARCHAR(45) NULL,
  user_agent     VARCHAR(255) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (created_at),
  KEY idx_audit_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Stock management (quantities only, no prices)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_suppliers (
  supplier_id    INT AUTO_INCREMENT PRIMARY KEY,
  supplier_name  VARCHAR(150) NOT NULL UNIQUE,
  contact_person VARCHAR(150) NULL,
  phone          VARCHAR(30)  NULL,
  email          VARCHAR(150) NULL,
  address        VARCHAR(255) NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- one delivery / purchase received (its lines are tbl_stock_in rows)
CREATE TABLE IF NOT EXISTS tbl_purchases (
  purchase_id    INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id    INT NULL,
  reference      VARCHAR(80) NULL,                 -- delivery note or order number
  purchase_date  DATE NOT NULL,
  note           VARCHAR(255) NULL,
  received_by    INT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pur_supplier FOREIGN KEY (supplier_id) REFERENCES tbl_suppliers(supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- every quantity leaving the stock: given to a patient, expired, damaged...
CREATE TABLE IF NOT EXISTS tbl_stock_out (
  stock_out_id   INT AUTO_INCREMENT PRIMARY KEY,
  medicine_id    INT NOT NULL,
  quantity       DECIMAL(10,2) NOT NULL,
  reason         ENUM('dispensed','expired','damaged','lost','returned','adjustment') NOT NULL,
  assignment_id  INT NULL,                         -- set when the medicine was given to a patient
  batch_no       VARCHAR(60) NULL,
  note           VARCHAR(255) NULL,
  recorded_by    INT NOT NULL,
  recorded_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_so_medicine (medicine_id, recorded_at),
  CONSTRAINT fk_so_medicine FOREIGN KEY (medicine_id) REFERENCES tbl_medicines(medicine_id),
  CONSTRAINT fk_so_assignment FOREIGN KEY (assignment_id) REFERENCES tbl_assignment(assignment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
