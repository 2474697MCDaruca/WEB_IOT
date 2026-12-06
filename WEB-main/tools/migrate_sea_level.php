<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/sea_level.sql'));
$facility = DB::one("SHOW COLUMNS FROM devices LIKE 'facility_id'");
if ($facility['Null'] === 'NO') {
    DB::connection()->exec('ALTER TABLE devices MODIFY facility_id INT NULL');
}
if (!DB::one("SHOW COLUMNS FROM devices LIKE 'sensor_type'")) {
    DB::connection()->exec("ALTER TABLE devices ADD sensor_type VARCHAR(16) NOT NULL DEFAULT 'temperature'");
}
if (!DB::one("SHOW COLUMNS FROM sea_level_latest LIKE 'water_level'")) {
    DB::connection()->exec('ALTER TABLE sea_level_latest MODIFY level_m DECIMAL(8,3) NULL, ADD water_level VARCHAR(4) NULL');
}
DB::connection()->exec('ALTER TABLE sea_level_latest MODIFY water_level VARCHAR(8) NULL');
if (!DB::one("SHOW COLUMNS FROM sea_level_latest LIKE 'raw_value'")) {
    DB::connection()->exec('ALTER TABLE sea_level_latest ADD raw_value SMALLINT UNSIGNED NULL');
}
DB::connection()->exec("CREATE TABLE IF NOT EXISTS sea_level_readings (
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
) ENGINE=InnoDB");
DB::run('INSERT IGNORE INTO sea_level_readings (device_id,sample_id,level_m,water_level,raw_value,received_at)
    SELECT device_id,sample_id,level_m,water_level,raw_value,received_at FROM sea_level_latest');
echo "Sea level monitoring schema ready.\n";
