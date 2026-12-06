<?php
declare(strict_types=1);
final class DemoPayments {
 public static function enabled(): bool {
  if(!(bool)(require dirname(__DIR__, 2).'/config/demo_payments.php')['enabled'])return false;
  $options=CashPayments::options();
  foreach(['gcash','bank','maya'] as $provider)if(empty($options[$provider]['available']))return true;
  return false;
 }
 private static function guard():void {if(!self::enabled())throw new HttpError('Demo payments are disabled.',404);}
 private static function amount(array $r,string $plan):int {
  if(!in_array($r['status'],['pending','confirmed','checked_in'],true))throw new HttpError('This booking is not available for payment.',409);
  $total=money_cents($r['total']);$paid=money_cents(DB::one('SELECT COALESCE(SUM(amount),0) amount FROM payments WHERE reservation_id=? AND voided_at IS NULL',[$r['id']])['amount']);
  $amount=$plan==='half'?min($total-$paid,max(0,intdiv($total+1,2)-$paid)):$total-$paid;
  if($amount<=0)throw new HttpError('This amount is already covered. Refresh and choose the remaining balance.',409);return $amount;
 }
 public static function start(array $u,int $id,array $d):array {
  self::guard();if($u['role']!=='guest')throw new HttpError('Only the guest can start a demo payment.',403);
  $provider=choice($d,'provider',['cash','gcash','maya','bank']);$plan=choice($d,'payment_plan',['full','half']);
  return DB::transaction(function()use($u,$id,$provider,$plan){
   $stub=DB::one('SELECT reservation_id FROM cash_requests WHERE id=?',[$id]);if(!$stub)throw new HttpError('Payment not found.',404);
   $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$stub['reservation_id']]);
   $slip=DB::one('SELECT * FROM cash_requests WHERE id=? FOR UPDATE',[$id]);$g=DB::one('SELECT user_id FROM guests WHERE id=?',[$slip['guest_id']]);
   if((int)$g['user_id']!==(int)$u['id'])throw new HttpError('Payment not found.',404);
   if($slip['state']!=='pending')throw new HttpError('This payment is no longer pending.',409);
   if($slip['transaction_reference']!=='')throw new HttpError('A payment reference was already submitted. Contact reception before starting a demo payment.',409);
   $amount=self::amount($r,$plan);$token=bin2hex(random_bytes(32));$reference='DEMO-'.strtoupper(bin2hex(random_bytes(8)));
   DB::run("UPDATE demo_payment_sessions SET state='superseded' WHERE slip_id=? AND state='pending'",[$id]);
   DB::run("INSERT INTO demo_payment_sessions(slip_id,token_hash,reference,provider,payment_plan,amount,booking_total,created_by,expires_at) VALUES(?,?,?,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))",[$id,hash('sha256',$token),$reference,$provider,$plan,decimal($amount),$r['total'],$u['id']]);
   $session=DB::one('SELECT expires_at FROM demo_payment_sessions WHERE id=?',[DB::id()]);
   return ['token'=>$token,'reference'=>$reference,'provider'=>$provider,'amount'=>decimal($amount),'expires_at'=>$session['expires_at'],'path'=>'api/demo-payment.php#token='.$token,'demo'=>true];
  });
 }
 public static function inspect(string $token):array {
  self::guard();if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new HttpError('Invalid demo payment link.',404);
  $s=DB::one('SELECT * FROM demo_payment_sessions WHERE token_hash=?',[hash('sha256',$token)]);if(!$s)throw new HttpError('Invalid demo payment link.',404);
  $state=$s['state'];if($state==='pending'&&$s['expires_at']<=date('Y-m-d H:i:s'))$state='expired';
  return ['reference'=>$s['reference'],'provider'=>$s['provider'],'amount'=>$s['amount'],'state'=>$state,'expires_at'=>$s['expires_at'],'demo'=>true];
 }
 public static function uploadProof(string $token,array $file):void {
  if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??''))throw new HttpError('Choose a JPG, PNG or WebP screenshot up to 2 MB.');
  if(($file['size']??0)>2097152)throw new HttpError('The screenshot must be 2 MB or smaller.');
  self::storeProof($token,(string)file_get_contents($file['tmp_name']));
 }
 public static function storeProof(string $token,string $bytes):void {
  self::guard();self::inspect($token);
  $info=@getimagesizefromstring($bytes);$mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
  if(strlen($bytes)>2097152||!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||($info['mime']??'')!==$mime||$info[0]*$info[1]>20000000)throw new HttpError('Upload a valid JPG, PNG or WebP image up to 2 MB (maximum 20 megapixels).');
  DB::transaction(function()use($token,$bytes,$mime){
   $s=DB::one('SELECT * FROM demo_payment_sessions WHERE token_hash=? FOR UPDATE',[hash('sha256',$token)]);
   if($s['state']!=='pending'||$s['expires_at']<=date('Y-m-d H:i:s'))throw new HttpError('This payment attempt is no longer active. Generate a new QR.',409);
   if($s['provider']==='cash')throw new HttpError('Cash payments do not require an online payment screenshot.');
   DB::run('UPDATE demo_payment_sessions SET proof_data=?,proof_mime=? WHERE id=?',[$bytes,$mime,$s['id']]);
  });
 }
 public static function proof(array $u,int $slipId):array {
  $rows=Resort::list($u,'cash_requests',['id'=>$slipId])['rows'];
  if(!$rows)throw new HttpError('Payment not found.',404);
  $proof=DB::one("SELECT proof_data,proof_mime FROM demo_payment_sessions WHERE slip_id=? AND payment_id=? AND state='paid' AND proof_data IS NOT NULL",[$slipId,$rows[0]['payment_id']]);
  if(!$proof)throw new HttpError('No payment proof was uploaded.',404);return $proof;
 }
 public static function complete(array $d):array {
  self::guard();$token=field($d,'token',64);
  if(!in_array($d['accept_policy']??false,[true,1,'1'],true))throw new HttpError('Acknowledge the cancellation policy and demo notice to continue.');
  self::inspect($token);
  return DB::transaction(function()use($token){
   $stub=DB::one('SELECT s.id,c.reservation_id,s.slip_id FROM demo_payment_sessions s JOIN cash_requests c ON c.id=s.slip_id WHERE s.token_hash=?',[hash('sha256',$token)]);
   $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$stub['reservation_id']]);
   $slip=DB::one('SELECT * FROM cash_requests WHERE id=? FOR UPDATE',[$stub['slip_id']]);
   $s=DB::one('SELECT * FROM demo_payment_sessions WHERE id=? FOR UPDATE',[$stub['id']]);
   if($s['state']==='paid'){
    $p=DB::one('SELECT voided_at FROM payments WHERE id=?',[$s['payment_id']]);if(!$p||$p['voided_at'])throw new HttpError('This demo payment was voided.',409);
    return ['paid'=>true,'demo'=>true,'reference'=>$s['reference']];
   }
   if($s['state']!=='pending'||$s['expires_at']<=date('Y-m-d H:i:s'))throw new HttpError('This QR has expired or was replaced. Generate a new one from the guest portal.',409);
   if($s['provider']!=='cash'&&empty($s['proof_data']))throw new HttpError('Upload your payment screenshot before submitting this online demo payment.');
   if($slip['state']!=='pending'||money_cents($r['total'])!==money_cents($s['booking_total'])||self::amount($r,$s['payment_plan'])!==money_cents($s['amount']))throw new HttpError('The booking or balance changed. Refresh the guest payment page.',409);
   $method=$s['provider']==='cash'?'cash':($s['provider']==='bank'?'bank_transfer':'ewallet');
   DB::run('INSERT INTO payments(reservation_id,amount,method,reference,notes,recorded_by,is_demo) VALUES(?,?,?,?,?,?,1)',[$r['id'],$s['amount'],$method,$s['reference'],'DEMO ONLY - no real money received. '.$s['provider'].' simulation.',$s['created_by']]);$pid=DB::id();
   DB::run("UPDATE cash_requests SET state='paid',payment_id=?,amount=?,payment_method=?,payment_provider=?,payment_plan=?,transaction_reference=?,policy_accepted_at=NOW() WHERE id=?",[$pid,$s['amount'],$method,$s['provider']==='cash'?'':$s['provider'],$s['payment_plan'],$s['reference'],$slip['id']]);
   DB::run("UPDATE demo_payment_sessions SET state='paid',payment_id=? WHERE id=?",[$pid,$s['id']]);
   DB::run("UPDATE demo_payment_sessions SET state='superseded' WHERE slip_id=? AND id<>? AND state='pending'",[$slip['id'],$s['id']]);
   audit('demo_payment_completed','cash_requests',(int)$slip['id'],$s['reference'].' - no real money received');
   notify_user((int)$s['created_by'],'Demo payment received for '.$r['reference'].'. No real money was charged. Your demo receipt is ready.');
   notify_team('Demo payment received for '.$r['reference'].' ('.$s['provider'].'). No real money was charged.');
   CashPayments::ensureConfirmed($r,(int)$s['created_by']);
   return ['paid'=>true,'demo'=>true,'reference'=>$s['reference']];
  });
 }
}
