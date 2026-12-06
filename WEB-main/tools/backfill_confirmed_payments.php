<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
$actor=DB::one("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='admin' AND u.active=1 ORDER BY u.id LIMIT 1");
if(!$actor)throw new RuntimeException('An active administrator is required.');
$count=0;
foreach(DB::all("SELECT r.id FROM reservations r WHERE r.status IN ('confirmed','checked_in') AND NOT EXISTS (SELECT 1 FROM cash_requests c WHERE c.reservation_id=r.id)") as $candidate){
 $created=DB::transaction(function()use($candidate,$actor){
  $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$candidate['id']]);
  if(DB::one('SELECT id FROM cash_requests WHERE reservation_id=?',[$r['id']]))return null;
  return CashPayments::ensureConfirmed($r,(int)$actor['id']);
 });
 if($created)$count++;
}
echo 'Created payment slips: '.$count.PHP_EOL;
