-- QuickDesk P0 fixes migration for an EXISTING database.
-- Run once in phpMyAdmin / MySQL client after backing up.
-- If step 1 fails, duplicate service names exist: delete the duplicate
-- service rows (keep the lowest id) and run it again.
USE quickdesk;

-- 1. Stop the seed from duplicating services on re-import.
ALTER TABLE services ADD UNIQUE KEY unique_service_name (name);

-- 2. Password reset tokens (forgot-password flow).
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

-- 3. Record when a token was called + faster slot-capacity checks.
ALTER TABLE bookings ADD COLUMN called_at TIMESTAMP NULL DEFAULT NULL AFTER student_note;
ALTER TABLE bookings ADD KEY idx_booking_slot (service_id, booking_date, time_slot, status);
