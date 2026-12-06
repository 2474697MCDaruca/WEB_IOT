ALTER TABLE payments ADD COLUMN IF NOT EXISTS is_demo TINYINT NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS demo_payment_sessions (
 id INT AUTO_INCREMENT PRIMARY KEY, slip_id INT NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE,
 reference VARCHAR(40) NOT NULL UNIQUE, provider ENUM('cash','gcash','maya','bank') NOT NULL,
 payment_plan ENUM('full','half') NOT NULL, amount DECIMAL(12,2) NOT NULL, booking_total DECIMAL(12,2) NOT NULL,
 state ENUM('pending','superseded','paid','expired') NOT NULL DEFAULT 'pending',
 created_by INT NOT NULL, payment_id INT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(slip_id) REFERENCES cash_requests(id), FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(payment_id) REFERENCES payments(id), INDEX(slip_id,state)
) ENGINE=InnoDB;
