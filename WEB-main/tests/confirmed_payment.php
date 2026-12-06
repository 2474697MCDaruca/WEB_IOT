<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
$source=$config['db_name'];
$testDb='resort360_test_payment_'.bin2hex(random_bytes(4));
$pdo=new PDO("mysql:host={$config['db_host']};port={$config['db_port']};dbname=$source;charset=utf8mb4",$config['db_user'],$config['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;}
try {
 $pdo->exec("CREATE DATABASE `$testDb`");
 $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
 $schema=[];foreach($tables as $t)$schema[]=$pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
 $pdo->exec("USE `$testDb`");$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
 foreach($schema as $sql)$pdo->exec($sql);
 $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
 foreach(['roles','permissions','role_permissions'] as $t)$pdo->exec("INSERT INTO `$t` SELECT * FROM `$source`.`$t`");
 $config['db_name']=$testDb;
 foreach([[1,'Manager'],[4,'Guest'],[4,'Other guest']] as [$role,$name])DB::run('INSERT INTO users(role_id,name,email,password_hash) VALUES(?,?,?,?)',[$role,$name,str_replace(' ','',$name).'@example.test',password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
 $users=DB::all('SELECT id,role_id FROM users ORDER BY id');$adminId=(int)$users[0]['id'];$guestId=(int)$users[1]['id'];$otherId=(int)$users[2]['id'];
 DB::run('INSERT INTO guests(user_id,name,email,phone) VALUES(?,?,?,?)',[$guestId,'Guest','Guest@example.test','09000000000']);
 DB::run("INSERT INTO facilities(name,type,capacity,nightly_rate,description) VALUES('Test Room','room',2,1000,'Test')");$fid=DB::id();
 $guest=['id'=>$guestId,'role'=>'guest','permissions'=>[]];$admin=['id'=>$adminId,'role'=>'admin','permissions'=>['reservations.manage','payments.manage']];
 $booking=Resort::reserve($guest,['facility_id'=>$fid,'guests_count'=>1,'arrival'=>date('Y-m-d',strtotime('+60 days')),'departure'=>date('Y-m-d',strtotime('+62 days')),'notes'=>'Test']);
 $rid=(int)$booking['id'];
 check((int)DB::one('SELECT COUNT(*) n FROM cash_requests')['n']===0,'Pending booking has no automatic slip');
 Resort::reservationStatus($admin,$rid,['status'=>'confirmed']);
 $slip=DB::one('SELECT * FROM cash_requests WHERE reservation_id=?',[$rid]);
 check($slip['amount']==='2000.00'&&$slip['state']==='pending','Confirmation creates full unpaid amount');
 check((int)DB::one('SELECT COUNT(*) n FROM payments')['n']===0,'Confirmation does not record payment');
 DB::transaction(function()use($rid,$adminId){$r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$rid]);CashPayments::ensureConfirmed($r,$adminId);});
 check((int)DB::one('SELECT COUNT(*) n FROM cash_requests')['n']===1,'Repeated ensure creates no duplicate');
 check(Resort::list($guest,'cash_requests',[])['total']===1,'Owner sees payment');
 check(Resort::list(['id'=>$otherId,'role'=>'guest','permissions'=>[]],'cash_requests',[])['total']===0,'Other guest cannot see payment');
 Resort::reservationStatus($guest,$rid,['status'=>'cancelled']);
 check(DB::one('SELECT state FROM cash_requests WHERE id=?',[$slip['id']])['state']==='cancelled','Cancellation closes payment slip');
 DB::run("UPDATE reservations SET status='confirmed' WHERE id=?",[$rid]);
 DB::run("INSERT INTO payments(reservation_id,amount,method,recorded_by) VALUES(?,500,'cash',?)",[$rid,$adminId]);
 $new=DB::transaction(function()use($rid,$adminId){$r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$rid]);return CashPayments::ensureConfirmed($r,$adminId);});
 check(DB::one('SELECT amount FROM cash_requests WHERE id=?',[$new['id']])['amount']==='1500.00','Existing partial payment deducted');
 CashPayments::act($admin,(int)$new['id'],['action'=>'receive','expected_amount'=>'1500.00','expected_method'=>'cash','expected_reference'=>'']);
 $none=DB::transaction(function()use($rid,$adminId){return CashPayments::ensureConfirmed(DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$rid]),$adminId);});
 check($none===null,'Fully paid booking gets no new request');
require __DIR__.'/booking_communication_cases.php';
require __DIR__.'/demo_payment_cases.php';
} finally { $pdo->exec("DROP DATABASE IF EXISTS `$testDb`"); }
