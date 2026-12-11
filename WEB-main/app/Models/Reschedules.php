<?php
declare(strict_types=1);
final class Reschedules {
 public static function availability(array $u,int $rid,array $d): array {
  $r=DB::one('SELECT * FROM reservations WHERE id=?',[$rid]);
  if(!$r)throw new HttpError('Reservation not found.',404);
  if($u['role']==='guest'){
   $g=DB::one('SELECT user_id FROM guests WHERE id=?',[$r['guest_id']]);
   if((int)$g['user_id']!==(int)$u['id'])throw new HttpError('Reservation not found.',404);
  }else Auth::require($u,'reservations.manage');
  if($r['status']!=='confirmed')throw new HttpError('Only confirmed reservations can be rescheduled.',409);
  [$a,$b,$n]=dates($d);self::available($r,$a,$b);
  return ['available'=>true,'nights'=>$n];
 }
 public static function act(array $u,int $rid,array $d): array {
  $action=choice($d,'action',['request_reschedule','quote_reschedule','accept_reschedule','reject_reschedule']);
  return DB::transaction(function()use($u,$rid,$d,$action){
   DB::all('SELECT id FROM facilities ORDER BY id FOR UPDATE');
   $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$rid]);
   if(!$r)throw new HttpError('Reservation not found.',404);
   $g=DB::one('SELECT user_id FROM guests WHERE id=?',[$r['guest_id']]);
   if($u['role']==='guest'){
    if((int)$g['user_id']!==(int)$u['id'])throw new HttpError('Reservation not found.',404);
   }else Auth::require($u,'reservations.manage');
   if($r['status']!=='confirmed')throw new HttpError('Only confirmed reservations can be rescheduled.',409);
   $request=DB::one("SELECT * FROM reschedule_requests WHERE reservation_id=? AND status IN ('requested','quoted') ORDER BY id DESC LIMIT 1 FOR UPDATE",[$rid]);
   if($action==='request_reschedule'){
    if($u['role']!=='guest')throw new HttpError('The guest must request the new dates.',403);
    if($request)throw new HttpError('A reschedule request is already awaiting review or acceptance.',409);
    [$a,$b]=dates($d);$reason=field($d,'reason',1000);
    if($a===$r['arrival']&&$b===$r['departure'])throw new HttpError('Choose different dates.');
    self::available($r,$a,$b);
    DB::run('INSERT INTO reschedule_requests(reservation_id,arrival,departure,reason) VALUES(?,?,?,?)',[$rid,$a,$b,$reason]);
    $id=DB::id();notify_team($r['reference'].' requests a reschedule to '.$a.' - '.$b.'. Review the dates and quote the additional fee.');
    audit('reschedule_requested','reservations',$rid);return ['id'=>$id];
   }
   if(!$request)throw new HttpError('No active reschedule request.',404);
   if($action==='reject_reschedule'){
    if($u['role']==='guest'){$state='cancelled';$note='Guest declined or withdrew the reschedule request.';}
    else {Auth::require($u,'users.manage');$state='rejected';$note=field($d,'note',1000);}
    DB::run('UPDATE reschedule_requests SET status=?,note=? WHERE id=?',[$state,$note,$request['id']]);
    audit('reschedule_'.$state,'reservations',$rid);return ['id'=>$request['id']];
   }
   if($action==='quote_reschedule'){
    Auth::require($u,'users.manage');
    if($request['status']!=='requested')throw new HttpError('A quote has already been sent to the guest.',409);
    self::available($r,$request['arrival'],$request['departure']);
    $fee=money_cents($d['fee']??'');$note=field($d,'note',1000,false);
    $n=(int)(new DateTimeImmutable($request['arrival']))->diff(new DateTimeImmutable($request['departure']))->days;
    $total=money_cents($r['nightly_rate'])*$n+money_cents($r['reschedule_fees'])+$fee;
    $paid=self::paid($rid);if($total<$paid)throw new HttpError('The quoted total is below payments received. Resolve settlement with the guest before rescheduling.');
    DB::run("UPDATE reschedule_requests SET status='quoted',fee=?,new_total=?,note=?,reviewed_by=? WHERE id=?",[decimal($fee),decimal($total),$note,$u['id'],$request['id']]);
    if($g['user_id'])notify_user((int)$g['user_id'],$r['reference'].': reschedule quote ready. New total PHP '.decimal($total).', additional fee PHP '.decimal($fee).'. Open your reservation to accept or decline.');
    audit('reschedule_quoted','reservations',$rid);return ['id'=>$request['id']];
   }
   if($u['role']!=='guest')throw new HttpError('The guest must accept the quoted fee.',403);
   if($request['status']!=='quoted')throw new HttpError('Wait for the administrator to quote the fee.',409);
   self::available($r,$request['arrival'],$request['departure']);
   if(money_cents($request['new_total'])<self::paid($rid))throw new HttpError('The balance has changed. Contact reception.',409);
   if(DB::one("SELECT id FROM cash_requests c WHERE reservation_id=? AND state='pending' AND (transaction_reference<>'' OR EXISTS(SELECT 1 FROM cash_request_proofs cp WHERE cp.slip_id=c.id))",[$rid]))throw new HttpError('An e-payment is awaiting verification. Contact reception before accepting the reschedule.',409);
   DB::run('UPDATE reservations SET arrival=?,departure=?,total=?,reschedule_fees=reschedule_fees+? WHERE id=?',[$request['arrival'],$request['departure'],$request['new_total'],$request['fee'],$rid]);
   DB::run("UPDATE reschedule_requests SET status='accepted' WHERE id=?",[$request['id']]);
   CashPayments::closePending($rid,'Reservation rescheduled. Use the updated payment slip.');
   $updated=DB::one('SELECT * FROM reservations WHERE id=?',[$rid]);CashPayments::ensureConfirmed($updated,(int)$request['reviewed_by']);
   notify_team($r['reference'].' reschedule accepted by guest. New dates: '.$request['arrival'].' - '.$request['departure']);
   if($g['user_id'])notify_user((int)$g['user_id'],$r['reference'].' rescheduled and confirmed. Check Payment for the updated balance.');
   audit('reschedule_accepted','reservations',$rid);return ['id'=>$request['id']];
  });
 }
 private static function paid(int $rid): int {return money_cents(DB::one('SELECT COALESCE(SUM(amount),0) amount FROM payments WHERE reservation_id=? AND voided_at IS NULL',[$rid])['amount']);}
 private static function available(array $r,string $a,string $b): void {
  dates(['arrival'=>$a,'departure'=>$b]);
  $f=DB::one("SELECT id FROM facilities WHERE id=? AND status='available' AND archived_at IS NULL",[$r['facility_id']]);
  if(!$f||DB::one("SELECT id FROM reservations WHERE facility_id=? AND id<>? AND status IN ('pending','confirmed','checked_in') AND arrival<? AND departure>?",[$r['facility_id'],$r['id'],$b,$a]))throw new HttpError('The requested dates are unavailable. Your original reservation is unchanged.',409);
 }
}
