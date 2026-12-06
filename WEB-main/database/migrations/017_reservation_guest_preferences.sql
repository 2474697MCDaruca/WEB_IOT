CREATE TABLE IF NOT EXISTS reservation_guest_preferences (
    reservation_id INT PRIMARY KEY,
    arrival_window VARCHAR(30) NOT NULL DEFAULT '',
    details_confirmed TINYINT NOT NULL DEFAULT 0,
    guidelines_reviewed TINYINT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
