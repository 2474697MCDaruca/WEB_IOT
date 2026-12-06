<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
if (!DB::one("SHOW COLUMNS FROM readings LIKE 'humidity'")) {
    DB::connection()->exec('ALTER TABLE readings ADD COLUMN humidity DECIMAL(5,2) NULL AFTER temperature, ADD CONSTRAINT chk_readings_humidity CHECK (humidity BETWEEN 0 AND 100)');
}
echo "Sensor humidity schema ready.\n";
