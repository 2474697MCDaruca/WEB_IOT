CREATE TABLE IF NOT EXISTS sea_level_latest (
    device_id INT PRIMARY KEY,
    sample_id VARCHAR(80) NOT NULL,
    level_m DECIMAL(8,3) NULL,
    water_level VARCHAR(8) NULL,
    raw_value SMALLINT UNSIGNED NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sea_level_readings (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    device_id INT NOT NULL,
    sample_id VARCHAR(80) NOT NULL,
    level_m DECIMAL(8,3) NULL,
    water_level VARCHAR(8) NULL,
    raw_value SMALLINT UNSIGNED NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sea_level_sample (device_id,sample_id),
    INDEX idx_sea_level_time (device_id,received_at),
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;
