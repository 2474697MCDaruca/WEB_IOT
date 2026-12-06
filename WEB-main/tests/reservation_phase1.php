<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
if (!str_starts_with($config['db_name'],'resort360_test')) { fwrite(STDERR,"An isolated resort360_test database is required; the test was not run.\n"); exit(1); }

$suffix=strtoupper(bin2hex(random_bytes(5)));
$email='phase1-'.$suffix.'@example.test';
$userId=null;$guestId=null;$facilityIds=[];$reservationIds=[];$groupId=null;$groupReference=null;$singleReference=null;
$assert=static function(bool $condition,string $message): void { if(!$condition)throw new RuntimeException($message); };
try {
    DB::run('INSERT INTO users(role_id,name,email,password_hash) VALUES(4,?,?,?)',['Phase 1 Test Guest',$email,password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
    $userId=DB::id();
    DB::run('INSERT INTO guests(user_id,name,email,phone) VALUES(?,?,?,?)',[$userId,'Phase 1 Test Guest',$email,'09000000000']);
    $guestId=DB::id();
    foreach([['Room A',2,'100.00'],['Cottage B',4,'200.00']] as [$label,$capacity,$rate]){
        DB::run('INSERT INTO facilities(name,type,capacity,nightly_rate,status,description) VALUES(?,?,?,?,?,?)',['Phase 1 '.$suffix.' '.$label,'room',$capacity,$rate,'available','WiFi, Swimming Pool Access']);
        $facilityIds[]=DB::id();
    }
    for($index=1;$index<=19;$index++){
        DB::run('INSERT INTO facilities(name,type,capacity,nightly_rate,status,description) VALUES(?,?,?,?,?,?)',['Phase 1 '.$suffix.' Room '.$index,'room',1,'50.00','available','WiFi']);
        $facilityIds[]=DB::id();
    }

    $arrival=date('Y-m-d',strtotime('+45 days'));$departure=date('Y-m-d',strtotime('+47 days'));
    $guest=['id'=>$userId,'role'=>'guest','permissions'=>[]];
    $units=[];
    foreach($facilityIds as $index=>$facilityId){
        $units[]=['facility_id'=>$facilityId,'guests_count'=>$index===1?2:1,'expected_nightly_rate'=>$index===0?'100.00':($index===1?'200.00':'50.00')];
    }
    $group=Resort::reserveGroup($guest,[
        'arrival'=>$arrival,'departure'=>$departure,'notes'=>'Phase one group test',
        'units'=>$units,
    ]);
    $groupReference=$group['group_reference'];
    $groupRow=DB::one('SELECT id FROM reservation_groups WHERE reference=?',[$groupReference]);
    $groupId=(int)$groupRow['id'];
    $groupRows=DB::all('SELECT id,facility_id,guests_count,total,group_id FROM reservations WHERE group_id=? ORDER BY id',[$groupId]);
    foreach($groupRows as $row)$reservationIds[]=(int)$row['id'];
    $assert(count($groupRows)===21,'A group booking must support every selected active unit without a fixed 20-unit cap.');
    $assert($group['total']==='2500.00','Combined total must reflect all nightly rates and nights.');
    $assert(array_sum(array_column($groupRows,'guests_count'))===22,'Per-unit guest allocations must be retained.');

    $manager=['id'=>$userId,'role'=>'admin','permissions'=>['reservations.manage']];
    $calendar=Resort::calendar($manager,['from'=>$arrival,'to'=>$departure,'facility_id'=>$facilityIds[0]]);
    $assert(count($calendar['reservations'])===1&&$calendar['reservations'][0]['group_reference']===$groupReference,'The staff calendar must show the linked booking group.');
    $calendarFields=array_keys($calendar['reservations'][0]);
    $assert(!in_array('guest_email',$calendarFields,true)&&!in_array('guest_phone',$calendarFields,true),'Calendar results must not expose guest contact details.');
    $listed=Resort::list($manager,'reservations',['search'=>$groupReference,'per_page'=>25]);
    $assert($listed['total']===21,'Reservation search must find every unit by shared group reference.');

    $guestDenied=false;
    try { Resort::calendar($guest,['from'=>$arrival,'to'=>$departure]); }
    catch(HttpError $error) { $guestDenied=$error->status===403; }
    $assert($guestDenied,'Guests must not access the staff calendar.');

    $conflictRejected=false;
    try {
        Resort::reserveGroup($guest,['arrival'=>$arrival,'departure'=>$departure,'units'=>[
            ['facility_id'=>$facilityIds[0],'guests_count'=>1,'expected_nightly_rate'=>'100.00'],
            ['facility_id'=>$facilityIds[1],'guests_count'=>1,'expected_nightly_rate'=>'200.00'],
        ]]);
    } catch(HttpError $error) { $conflictRejected=$error->status===409; }
    $assert($conflictRejected,'A unit conflict must reject the entire group transaction.');
    $assert((int)DB::one('SELECT COUNT(*) n FROM reservations WHERE facility_id=? AND arrival=?',[$facilityIds[0],$arrival])['n']===1,'A rejected group must not leave a partial reservation.');

    $singleArrival=$departure;
    $single=Resort::reserve($guest,['arrival'=>$singleArrival,'departure'=>date('Y-m-d',strtotime($singleArrival.' +1 day')),'facility_id'=>$facilityIds[1],'guests_count'=>1,'notes'=>'Existing single booking']);
    $reservationIds[]=(int)$single['id'];
    $singleReference=$single['reference'];
    $assert(DB::one('SELECT group_id FROM reservations WHERE id=?',[$single['id']])['group_id']===null,'The existing single-unit workflow must remain ungrouped.');
    echo "PASS uncapped grouped reservations, combined pricing, staff calendar privacy, overlap rollback and single-booking compatibility.\n";
} catch(Throwable $error) {
    fwrite(STDERR,"FAIL Phase 1 reservation test: ".$error->getMessage()."\n");
    throw $error;
} finally {
    foreach($reservationIds as $id)DB::run('DELETE FROM audit_logs WHERE entity=\'reservations\' AND entity_id=?',[$id]);
    if($groupReference)DB::run('DELETE FROM notifications WHERE message LIKE ?',["%$groupReference%"]);
    foreach($reservationIds as $id)DB::run('DELETE FROM reservations WHERE id=?',[$id]);
    if($groupId){
        DB::run('DELETE FROM audit_logs WHERE entity=\'reservation_groups\' AND entity_id=?',[$groupId]);
        DB::run('DELETE FROM reservation_groups WHERE id=?',[$groupId]);
    }
    if($singleReference)DB::run('DELETE FROM notifications WHERE message LIKE ?',["%$singleReference%"]);
    foreach($facilityIds as $id)DB::run('DELETE FROM facilities WHERE id=?',[$id]);
    if($guestId)DB::run('DELETE FROM guests WHERE id=?',[$guestId]);
    if($userId)DB::run('DELETE FROM users WHERE id=?',[$userId]);
}
