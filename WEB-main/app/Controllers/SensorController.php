<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
// Device ingestion uses a bearer credential, never browser session authorization.
try {
    if($_SERVER['REQUEST_METHOD']!=='POST')throw new HttpError('POST is required.',405);
    $bearer=$_SERVER['HTTP_AUTHORIZATION']??'';
    if(!preg_match('/^Bearer ([a-f0-9]{64})$/',$bearer,$m))throw new HttpError('Device credential required.',401);
    $d = body();
    if (array_key_exists('water_level', $d) || array_key_exists('sea_level_m', $d)) {
        $state = array_key_exists('water_level', $d) ? choice($d, 'water_level', ['normal','rising','high','low']) : null;
        $raw = array_key_exists('raw_value', $d) ? integer($d, 'raw_value', 0, 4095) : null;
        $level = $state === null ? filter_var($d['sea_level_m'], FILTER_VALIDATE_FLOAT) : null;
        if ($level !== null && ($level === false || !is_finite($level) || abs($level) > 99999.999)) {
            throw new HttpError('Send a valid sea level in meters.');
        }
        $sample = field($d, 'sample_id', 80);
        if (!preg_match('/^[A-Za-z0-9._:-]+$/', $sample)) throw new HttpError('Invalid sample ID.');
        $result = DB::transaction(function () use ($m, $level, $state, $sample, $raw) {
            $device = DB::one('SELECT id,sensor_type FROM devices WHERE key_hash=? AND active=1 FOR UPDATE', [hash('sha256', $m[1])]);
            if (!$device) throw new HttpError('Invalid device credential.', 401);
            if ($state !== null && $device['sensor_type'] !== 'sea_level') throw new HttpError('Register a sea level device for water level readings.', 422);
            $id = $device['id'];
            $recorded = DB::one('SELECT level_m,water_level,raw_value FROM sea_level_readings WHERE device_id=? AND sample_id=?', [$id,$sample]);
            if ($recorded) {
                $savedLevel = $recorded['level_m'] === null ? null : (float)$recorded['level_m'];
                if ($recorded['water_level'] !== $state || $savedLevel !== ($level === null ? null : round($level, 3)) || ($recorded['raw_value'] === null ? null : (int)$recorded['raw_value']) !== $raw) throw new HttpError('Sample ID already has different sensor values.', 409);
                return ['duplicate'=>true];
            }
            $last = DB::one('SELECT sample_id,level_m,water_level,raw_value,TIMESTAMPDIFF(SECOND,received_at,NOW()) age FROM sea_level_latest WHERE device_id=?', [$id]);
            if ($last && $last['sample_id'] === $sample) {
                $savedLevel = $last['level_m'] === null ? null : (float)$last['level_m'];
                if ($last['water_level'] !== $state || $savedLevel !== ($level === null ? null : round($level, 3)) || ($last['raw_value'] === null ? null : (int)$last['raw_value']) !== $raw) throw new HttpError('Sample ID already has different sensor values.', 409);
                return ['duplicate'=>true];
            }
            if ($last && $last['age'] < 5) throw new HttpError('Send at most one new sample every five seconds.', 429);
            DB::run('INSERT INTO sea_level_readings (device_id,sample_id,level_m,water_level,raw_value) VALUES (?,?,?,?,?)', [$id,$sample,$level,$state,$raw]);
            DB::run('INSERT INTO sea_level_latest (device_id,sample_id,level_m,water_level,raw_value) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE sample_id=VALUES(sample_id),level_m=VALUES(level_m),water_level=VALUES(water_level),raw_value=VALUES(raw_value),received_at=NOW()', [$id,$sample,$level,$state,$raw]);
            DB::run('UPDATE devices SET last_seen=NOW() WHERE id=?', [$id]);
            return ['duplicate'=>false];
        });
        json_response($result, 'Sea level received.');
    }
    $temp=filter_var($d['temperature']??null,FILTER_VALIDATE_FLOAT);
    if($temp===false||$temp< -55||$temp>125)throw new HttpError('Temperature must be between -55 and 125°C.');
    $humidity=null;
    if(array_key_exists('humidity',$d)&&$d['humidity']!==null){$humidity=filter_var($d['humidity'],FILTER_VALIDATE_FLOAT);if($humidity===false||!is_finite($humidity)||$humidity<0||$humidity>100)throw new HttpError('Humidity must be between 0 and 100%.');}
    $sample=field($d,'sample_id',80);if(!preg_match('/^[A-Za-z0-9._:-]+$/',$sample))throw new HttpError('Invalid sample ID.');
    $result=DB::transaction(function()use($m,$temp,$sample,$humidity){
        $dev=DB::one('SELECT * FROM devices WHERE key_hash=? AND active=1 FOR UPDATE',[hash('sha256',$m[1])]);if(!$dev)throw new HttpError('Invalid device credential.',401);
        $existing=DB::one('SELECT id,temperature,humidity FROM readings WHERE device_id=? AND sample_id=?',[$dev['id'],$sample]);
        if($existing){if((float)$existing['temperature']!==round($temp,2)||($existing['humidity']===null?null:(float)$existing['humidity'])!==($humidity===null?null:round($humidity,2)))throw new HttpError('Sample ID already has different sensor values.',409);return ['id'=>$existing['id'],'duplicate'=>true];}
        if($dev['last_seen']&&time()-strtotime($dev['last_seen'])<5)throw new HttpError('Send at most one new sample every five seconds.',429);
        DB::run('INSERT INTO readings(device_id,sample_id,temperature,humidity) VALUES(?,?,?,?)',[$dev['id'],$sample,$temp,$humidity]);$id=DB::id();DB::run('UPDATE devices SET last_seen=NOW() WHERE id=?',[$dev['id']]);return ['id'=>$id,'duplicate'=>false];
    });json_response($result,'Temperature received.');
}catch(Throwable $e){fail_response($e);}
