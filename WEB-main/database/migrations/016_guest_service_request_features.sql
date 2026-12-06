ALTER TABLE guest_requests
    MODIFY status ENUM('open','in_progress','resolved','closed','rejected') NOT NULL DEFAULT 'open',
    ADD COLUMN IF NOT EXISTS priority ENUM('normal','urgent') NOT NULL DEFAULT 'normal',
    ADD COLUMN IF NOT EXISTS preferred_service_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS guest_request_attachments (
    request_id INT PRIMARY KEY,
    image_data MEDIUMBLOB NOT NULL,
    image_mime VARCHAR(30) NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(request_id) REFERENCES guest_requests(id) ON DELETE CASCADE,
    FOREIGN KEY(uploaded_by) REFERENCES users(id),
    INDEX(uploaded_at)
) ENGINE=InnoDB;
