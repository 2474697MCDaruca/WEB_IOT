<?php
// Real HTTP integration test. Temporary device and readings are removed on completion.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/bootstrap.php';
$endpoint=$argv[1]??'http://127.0.0.1:8080/api/sensor.php';
$key=bin2hex(random_bytes(32));
DB::run('INSERT INTO devices(sensor_type,facility_id,name,key_hash,stale_minutes,active) VALUES(?,NULL,?,?,1,1)', ['sea_level','Temporary water integration check',hash('sha256',$key)]);
$id=DB::id();
function sendWater(array $data, ?string $credential=null): array {
    global $endpoint,$key;
    $c=curl_init($endpoint);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.($credential??$key)],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
    $body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    return [$status,json_decode($body?:'{}',true)];
}
function verifyWater(bool $ok,string $label): void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
try {
    foreach (['normal'=>100,'rising'=>700,'high'=>1200,'low'=>0] as $state=>$raw) {
        DB::run('UPDATE sea_level_latest SET received_at=DATE_SUB(NOW(), INTERVAL 10 SECOND) WHERE device_id=?',[$id]);
        $sample=['sample_id'=>'water-'.$state,'water_level'=>$state,'raw_value'=>$raw];
        [$status]=sendWater($sample); verifyWater($status===200,"$state accepted");
        $row=DB::one('SELECT water_level,raw_value FROM sea_level_latest WHERE device_id=?',[$id]);
        verifyWater($row['water_level']===$state && (int)$row['raw_value']===$raw,"$state persisted correctly");
    }
    [$status,$body]=sendWater($sample);verifyWater($status===200 && $body['data']['duplicate'],'identical retry deduplicated');
    [$status]=sendWater(array_replace($sample,['raw_value'=>5]));verifyWater($status===409,'conflicting retry rejected');
    [$status]=sendWater(array_replace($sample,['sample_id'=>'too-soon']));verifyWater($status===429,'rate limit enforced');
    [$status]=sendWater(array_replace($sample,['raw_value'=>4096]));verifyWater($status===422,'invalid ADC value rejected');
    [$status]=sendWater(array_replace($sample,['water_level'=>'unknown']));verifyWater($status===422,'invalid state rejected');
    [$status]=sendWater($sample,str_repeat('0',64));verifyWater($status===401,'invalid credential rejected');
    DB::run('UPDATE sea_level_latest SET received_at=DATE_SUB(NOW(), INTERVAL 10 SECOND) WHERE device_id=?',[$id]);
    [$status]=sendWater(['sample_id'=>'legacy-meters','sea_level_m'=>1.25]);verifyWater($status===200,'existing meter readings remain supported');
} finally {
    DB::run('DELETE FROM sea_level_latest WHERE device_id=?',[$id]);
    DB::run('DELETE FROM devices WHERE id=?',[$id]);
}
