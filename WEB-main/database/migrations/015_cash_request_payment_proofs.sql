CREATE TABLE IF NOT EXISTS cash_request_proofs (
    slip_id INT PRIMARY KEY,
    proof_data MEDIUMBLOB NOT NULL,
    proof_mime VARCHAR(30) NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(slip_id) REFERENCES cash_requests(id) ON DELETE CASCADE,
    FOREIGN KEY(uploaded_by) REFERENCES users(id),
    INDEX(uploaded_at)
) ENGINE=InnoDB;
