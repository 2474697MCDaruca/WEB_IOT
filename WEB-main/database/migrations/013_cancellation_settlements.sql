CREATE TABLE IF NOT EXISTS cancellation_settlements (
    reservation_id INT PRIMARY KEY,
    paid_at_cancel DECIMAL(12,2) NOT NULL DEFAULT 0,
    non_refundable_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    retained_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('no_payment','review_required','retained','refund_recorded') NOT NULL,
    notes VARCHAR(1000) NOT NULL DEFAULT '',
    processed_by INT NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (processed_by) REFERENCES users(id),
    CHECK (paid_at_cancel >= 0),
    CHECK (non_refundable_fee >= 0),
    CHECK (retained_amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cancellation_refunds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method ENUM('cash','bank_transfer','ewallet') NOT NULL,
    reference VARCHAR(100) NOT NULL DEFAULT '',
    notes VARCHAR(500) NOT NULL,
    recorded_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (recorded_by) REFERENCES users(id),
    INDEX (reservation_id,created_at),
    CHECK (amount > 0)
) ENGINE=InnoDB;
