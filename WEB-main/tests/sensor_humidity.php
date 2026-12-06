<?php
// Integration check: creates its own temporary device and removes it in finally.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/bootstrap.php';
$endpoint=$argv[1]??'http://192.168.1.28:8081/api/sensor.php';
$key=bin2hex(random_bytes(32));
$facility=DB::one('SELECT id FROM facilities LIMIT 1');
if (!$facility) throw new RuntimeException('A facility is required.');
DB::run('INSERT INTO devices(facility_id,name,key_hash,min_temp,max_temp,stale_minutes,active) VALUES(?,?,?,?,?,?,1)',[$facility['id'],'Temporary sensor integration check',hash('sha256',$key),15,40,5]);
$id=DB::id();
function sendSample(array $payload, string $credential): array {
    global $endpoint;
    $c=curl_init($endpoint);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$credential],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
    $body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    return [$status,json_decode($body?:'{}',true)];
}
function check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
try {
    $p=['sample_id'=>'humidity-check','temperature'=>28.25,'humidity'=>65.5];
    [$status,$body]=sendSample($p,$key);check($status===200&&$body['success'],'temperature and humidity accepted');
    $row=DB::one('SELECT temperature,humidity FROM readings WHERE device_id=?',[$id]);check((float)$row['humidity']===65.5&&(float)$row['temperature']===28.25,'both measurements persisted');
    [$status,$body]=sendSample($p,$key);check($status===200&&$body['data']['duplicate'],'retry deduplicated');
    [$status]=sendSample(array_replace($p,['humidity'=>66]),$key);check($status===409,'conflicting humidity rejected');
    [$status]=sendSample(array_replace($p,['humidity'=>101]),$key);check($status===422,'out-of-range humidity rejected');
    [$status]=sendSample(array_replace($p,['sample_id'=>'too-soon']),$key);check($status===429,'rate limit enforced');
    [$status]=sendSample($p,str_repeat('0',64));check($status===401,'invalid key rejected');
    DB::run('UPDATE devices SET last_seen=NULL WHERE id=?',[$id]);
    [$status]=sendSample(['sample_id'=>'legacy','temperature'=>27],$key);check($status===200,'temperature-only devices remain compatible');
} finally {
    DB::run('DELETE FROM readings WHERE device_id=?',[$id]);
    DB::run('DELETE FROM devices WHERE id=?',[$id]);
}
