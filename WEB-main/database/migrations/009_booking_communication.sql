ALTER TABLE cash_requests ADD COLUMN IF NOT EXISTS payment_plan ENUM('full','half','custom') NOT NULL DEFAULT 'full', ADD COLUMN IF NOT EXISTS policy_accepted_at DATETIME NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS cancellation_reason VARCHAR(1000) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS cancellation_origin VARCHAR(10) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS reschedule_fees DECIMAL(12,2) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS reservation_emails (
 id INT AUTO_INCREMENT PRIMARY KEY, reservation_id INT NOT NULL, recipient VARCHAR(190) NOT NULL, recipient_name VARCHAR(100) NOT NULL, subject VARCHAR(255) NOT NULL, body TEXT NOT NULL,
 status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending', attempts INT NOT NULL DEFAULT 0, last_error VARCHAR(1000) NULL, next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(reservation_id) REFERENCES reservations(id), INDEX(status,next_attempt_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reschedule_requests (
 id INT AUTO_INCREMENT PRIMARY KEY, reservation_id INT NOT NULL, arrival DATE NOT NULL, departure DATE NOT NULL, reason VARCHAR(1000) NOT NULL,
 status ENUM('requested','quoted','accepted','rejected','cancelled') NOT NULL DEFAULT 'requested', fee DECIMAL(12,2) NULL, new_total DECIMAL(12,2) NULL, note VARCHAR(1000) NOT NULL DEFAULT '', reviewed_by INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(reservation_id) REFERENCES reservations(id), FOREIGN KEY(reviewed_by) REFERENCES users(id), INDEX(reservation_id,status)
) ENGINE=InnoDB;
