CREATE DATABASE IF NOT EXISTS quickdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quickdesk;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  student_id VARCHAR(40) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL,
  icon VARCHAR(12) NOT NULL DEFAULT '✦',
  average_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS token_counters (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED NOT NULL,
  booking_date DATE NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY unique_service_date (service_id, booking_date),
  CONSTRAINT fk_counter_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  booking_date DATE NOT NULL,
  time_slot VARCHAR(20) NOT NULL,
  token_number INT UNSIGNED NOT NULL,
  token_code VARCHAR(20) NOT NULL,
  status ENUM('waiting','called','in_service','completed','cancelled') NOT NULL DEFAULT 'waiting',
  estimated_wait_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  student_note VARCHAR(500) NULL,
  called_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_token_per_service_day (service_id, booking_date, token_number),
  KEY idx_booking_user (user_id, created_at),
  KEY idx_booking_queue (booking_date, service_id, status),
  KEY idx_booking_slot (service_id, booking_date, time_slot, status),
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at TIMESTAMP NOT NULL,
  used_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedback (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  message VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO services (name, description, icon, average_minutes, sort_order) VALUES
('Fees & Payments','Fee receipts, payment questions and account support.','₹',5,1),
('Student Documents','Certificates, forms and student record requests.','▤',8,2),
('General Enquiry','Get help finding the right department or person.','?',4,3),
('Scholarship Support','Scholarship forms, status and related questions.','✦',8,4),
('ID Card Services','Student ID card issues and replacement requests.','▣',6,5),
('Other Services','For queries that do not fit another category.','＋',6,6)
ON DUPLICATE KEY UPDATE description=VALUES(description), icon=VALUES(icon), average_minutes=VALUES(average_minutes), sort_order=VALUES(sort_order);
