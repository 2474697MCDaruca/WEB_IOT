<?php
declare(strict_types=1);
final class ReservationEmails {
 public static function queueWelcome(string $name,string $email): int {
  $config=require dirname(__DIR__, 2).'/config/config.php';$base=rtrim((string)($config['app_url']??''),'/');
  $loginUrl=$base!==''?$base.'/login.php':'http://localhost:8080/login.php';
  $subject='Welcome to MNB Beach Resort';
  $body="Hello {$name},\n\nThank you for registering with MNB Beach Resort. Your guest account is ready. Sign in here: {$loginUrl}\n";
  DB::run('INSERT INTO reservation_emails(reservation_id,recipient,recipient_name,subject,body) VALUES(NULL,?,?,?,?)',[$email,$name,$subject,$body]);
  return DB::id();
 }
 public static function queue(array $r,string $event,string $detail=''): int {
  if(!in_array($event,['confirmed','cancelled','checked_in','checked_out'],true))throw new LogicException('Unsupported reservation email event.');
  $g=DB::one('SELECT name,email FROM guests WHERE id=?',[$r['guest_id']]);
  $f=DB::one('SELECT name FROM facilities WHERE id=?',[$r['facility_id']]);
  $subject=match($event){'confirmed'=>'Your reservation is confirmed - '.$r['reference'],'cancelled'=>'Reservation cancellation update - '.$r['reference'],'checked_in'=>'Check-in notice - '.$r['reference'],default=>'Thank you for staying with us - '.$r['reference']};
  $body="Hello {$g['name']},\n\n";$ampBody='';
  if($event==='checked_out'){
   $plain="Thank you for staying at MNB Beach Resort! We hope you had a relaxing and memorable visit.\nRoom / cottage: {$f['name']}\nStay: {$r['arrival']} to {$r['departure']}\n\nIt was a pleasure having you as our guest. We look forward to welcoming you back. Have a safe trip home!\n\nWarm regards,\nThe MNB Beach Resort Team\n\n";
   $body="<div style=\"font-family:Arial,sans-serif;color:#243b32;max-width:620px;margin:auto\"><h2>Thank you for staying with us!</h2><p>Thank you for choosing MNB Beach Resort. We hope you had a relaxing and memorable visit.</p><p><strong>Room / cottage:</strong> ".htmlspecialchars($f['name'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."<br><strong>Stay:</strong> {$r['arrival']} to {$r['departure']}</p><p>It was a pleasure having you as our guest. We look forward to welcoming you back. Have a safe trip home!</p><p>Warm regards,<br>The MNB Beach Resort Team</p></div>";
  }else{
   $body.="Your reservation {$r['reference']} is {$event}.\nRoom / cottage: {$f['name']}\nArrival: {$r['arrival']}\nDeparture: {$r['departure']}\nBooking total: PHP {$r['total']}\n\n{$detail}\n\n";
  }
  if($event==='checked_out'){$plain.="Contact MNB Beach Resort if you need assistance.\n";if($ampBody!=='')$body.="\n<!--RESORT360_AMP_PART-->\n".$ampBody;$body.="\n<!--RESORT360_PLAIN_ALT-->\n".$plain;}
  else $body.="Contact MNB Beach Resort if you need assistance.\n";
  DB::run('INSERT INTO reservation_emails(reservation_id,recipient,recipient_name,subject,body) VALUES(?,?,?,?,?)',[$r['id'],$g['email'],$g['name'],$subject,$body]);return DB::id();
 }
 private static function ampFeedbackBody(string $action): string {
  $action=htmlspecialchars($action,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  return '<!doctype html><html amp4email><head><meta charset="utf-8"><script async src="https://cdn.ampproject.org/v0.js"></script><script async custom-element="amp-form" src="https://cdn.ampproject.org/v0/amp-form-0.1.js"></script><script async custom-template="amp-mustache" src="https://cdn.ampproject.org/v0/amp-mustache-0.2.js"></script><style amp4email-boilerplate>body{visibility:hidden}</style><style amp-custom>body{margin:0;padding:24px;background:#f3f6f1;color:#20352d;font-family:Arial,sans-serif}.card{max-width:580px;margin:0 auto;padding:28px;background:#fff;border:1px solid #dce6dc;border-radius:14px}h1{font-size:25px}label{display:block;margin-top:16px;margin-bottom:8px}select{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd8cf;border-radius:8px;background:#fff;font:16px Arial,sans-serif}textarea{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd8cf;border-radius:8px;font:16px Arial,sans-serif}.submit{margin-top:16px;padding:12px 20px;border:0;border-radius:7px;background:#285c43;color:#fff;font-size:16px}button{cursor:pointer}.fine{font-size:13px;color:#66756d}</style></head><body><main class="card"><h1>Thank you for staying with us!</h1><p>Rate your stay at MNB Beach Resort. Choose a rating, then send your feedback here in this email.</p><form method="post" action-xhr="'.$action.'"><label for="rating">Rating</label><select id="rating" name="rating" required><option value="">Choose a rating</option><option value="1">1 / 5</option><option value="2">2 / 5</option><option value="3">3 / 5</option><option value="4">4 / 5</option><option value="5">5 / 5</option></select><label for="review">Comment (optional)</label><textarea id="review" name="review" rows="4" maxlength="1500" placeholder="Tell us about your experience"></textarea><button class="submit" type="submit">Send feedback</button><div submit-success><template type="amp-mustache"><p role="status">{{message}}</p></template></div><div submit-error><template type="amp-mustache"><p role="alert">{{message}}</p></template></div></form><p class="fine">Your rating and comment will be added to the resort website feedback. This link can be used once.</p></main></body></html>';
 }
 public static function deliver(int $id,?callable $send=null): bool {
  $message=DB::transaction(function()use($id){
   $m=DB::one("SELECT * FROM reservation_emails WHERE id=? AND (subject='Welcome to MNB Beach Resort' OR subject LIKE 'Your reservation is confirmed - %' OR subject LIKE 'Reservation cancellation update - %' OR subject LIKE 'Check-in notice - %' OR subject LIKE 'Thank you for staying with us - %') FOR UPDATE",[$id]);
   if(!$m||!in_array($m['status'],['pending','failed'])||$m['next_attempt_at']>date('Y-m-d H:i:s'))return null;
   DB::run("UPDATE reservation_emails SET status='sending',attempts=attempts+1,next_attempt_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=?",[$id]);return $m;
  });
  if(!$message)return false;
  try {
   $isFeedback=str_starts_with($message['subject'],'Thank you for staying with us - ');
   ($send??[Mailer::class,'sendMessage'])(['email'=>$message['recipient'],'name'=>$message['recipient_name']],$message['subject'],$message['body'],$isFeedback);
   DB::run("UPDATE reservation_emails SET status='sent',sent_at=NOW(),last_error=NULL WHERE id=?",[$id]);return true;
  }catch(Throwable $e){
   DB::run("UPDATE reservation_emails SET status='failed',last_error=?,next_attempt_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=?",[mb_substr($e->getMessage(),0,1000),$id]);
   error_log('Reservation email delivery failed for queue #'.$id.': '.$e->getMessage());
   if((int)$message['attempts']===0)notify_team($message['reservation_id']?'Reservation email could not be sent for reservation #'.$message['reservation_id'].'. Automatic retry is scheduled.':'Guest account welcome email could not be sent. Automatic retry is scheduled.');
   return false;
  }
 }
 public static function process(): void {
  DB::run("UPDATE reservation_emails SET status='failed' WHERE status='sending' AND next_attempt_at<NOW()");
  foreach(DB::all("SELECT id FROM reservation_emails WHERE status IN ('pending','failed') AND next_attempt_at<=NOW() AND (subject='Welcome to MNB Beach Resort' OR subject LIKE 'Your reservation is confirmed - %' OR subject LIKE 'Reservation cancellation update - %' OR subject LIKE 'Check-in notice - %' OR subject LIKE 'Thank you for staying with us - %') ORDER BY id LIMIT 10") as $m)self::deliver((int)$m['id']);
 }
}
