<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
try {
    $migration=file_get_contents(__DIR__.'/../database/migrations/006_reservation_groups.sql');
    if ($migration===false) throw new RuntimeException('Unable to read the reservation groups migration.');
    DB::connection()->exec($migration);

    if (!DB::one("SHOW COLUMNS FROM reservations LIKE 'group_id'")) {
        DB::connection()->exec('ALTER TABLE reservations ADD COLUMN group_id INT NULL AFTER id');
    }
    if (!DB::one("SHOW INDEX FROM reservations WHERE Key_name='idx_reservations_group_id'")) {
        DB::connection()->exec('ALTER TABLE reservations ADD INDEX idx_reservations_group_id (group_id)');
    }
    if (!DB::one("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservations' AND COLUMN_NAME='group_id' AND REFERENCED_TABLE_NAME='reservation_groups'")) {
        DB::connection()->exec('ALTER TABLE reservations ADD CONSTRAINT fk_reservations_group FOREIGN KEY (group_id) REFERENCES reservation_groups(id)');
    }
    echo "Reservation group references are ready. Existing reservations were retained.\n";
} catch (Throwable $error) {
    fwrite(STDERR,$error->getMessage()."\n"); exit(1);
}
