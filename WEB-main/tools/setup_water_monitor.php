<?php
// Register only this sensor and keep its bearer credential in the protected IoT directory.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
$endpoint = $argv[1] ?? 'http://192.168.1.19:8081/api/sensor.php';
$target = __DIR__.'/../iot/resort360_water_monitor/config.h';
if (is_file($target)) { echo "Water configuration already exists; preserving device key.\n"; exit; }
$source = file_get_contents(__DIR__.'/../iot/resort360_esp32/config.h');
foreach (['WIFI_SSID','WIFI_PASSWORD'] as $name) {
    if (!preg_match('/'. $name .'\s*(?:=\s*)?"([^"\r\n]*)"/', $source, $m)) throw new RuntimeException("Missing $name in existing ESP32 config.");
    $wifi[$name] = $m[1];
}
$key = bin2hex(random_bytes(32));
DB::transaction(function () use ($key, $wifi, $target, $endpoint) {
    DB::run('INSERT INTO devices (sensor_type,facility_id,name,key_hash,stale_minutes,active) VALUES (?,?,?,?,?,1)',
        ['sea_level',null,'ESP32 Water Level Monitor',hash('sha256',$key),1]);
    $text = "// Local configuration. Contains a device credential; do not share.\n";
    foreach ($wifi + ['RESORT_ENDPOINT'=>$endpoint,'RESORT_DEVICE_KEY'=>$key] as $name=>$value) {
        $text .= '#define '.$name.' '.json_encode($value, JSON_UNESCAPED_SLASHES)."\n";
    }
    if (file_put_contents($target, $text) === false) throw new RuntimeException('Cannot save water monitor configuration.');
});
echo "Water device registered; local Wi-Fi configuration saved. No readings fabricated.\n";
