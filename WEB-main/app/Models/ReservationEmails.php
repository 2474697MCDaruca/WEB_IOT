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
  $html=in_array($event,['cancelled','checked_in','checked_out'],true);
  if($html){
   [$title,$intro]=match($event){
    'cancelled'=>['Reservation update','We’re writing to let you know about a change to your reservation.'],
    'checked_in'=>['Welcome to MNB Beach Resort','Your check-in has been recorded. We hope you enjoy your stay.'],
    default=>['Thank you for staying with us','We hope you had a relaxing and memorable visit. Have a safe trip home!'],
   };
   $plain="Hello {$g['name']},\n\n{$title}\n{$intro}\n\nReservation: {$r['reference']}\nRoom / cottage: {$f['name']}\nCheck-in: {$r['arrival']}\nCheck-out: {$r['departure']}\nBooking total: PHP {$r['total']}\n\n{$detail}\n\nWarm regards,\nThe MNB Beach Resort Team\nContact MNB Beach Resort if you need assistance.\n";
   $body=self::eventEmailHtml($title,$intro,$r,$f['name'],$g['name'],$detail,$plain);
  }else{
   $body="Hello {$g['name']},\n\nYour reservation {$r['reference']} is {$event}.\nRoom / cottage: {$f['name']}\nArrival: {$r['arrival']}\nDeparture: {$r['departure']}\nBooking total: PHP {$r['total']}\n\n{$detail}\n\nContact MNB Beach Resort if you need assistance.\n";
  }
  DB::run('INSERT INTO reservation_emails(reservation_id,recipient,recipient_name,subject,body) VALUES(?,?,?,?,?)',[$r['id'],$g['email'],$g['name'],$subject,$body]);return DB::id();
 }
 private static function eventEmailHtml(string $title,string $intro,array $r,string $facility,string $guestName,string $detail,string $plain): string {
  $e=static fn($value):string=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  $rows=[['Reservation reference',$r['reference']],['Room / cottage',$facility],['Check-in',$r['arrival']],['Check-out',$r['departure']],['Booking total','PHP '.$r['total']]];
  $details='';foreach($rows as [$label,$value])$details.='<tr><td style="padding:11px 0;color:#b8d0cb;font-size:14px;border-bottom:1px solid #355255">'.$e($label).'</td><td align="right" style="padding:11px 0;color:#ffffff;font-size:14px;font-weight:bold;border-bottom:1px solid #355255">'.$e($value).'</td></tr>';
  return '<!doctype html><html><body style="margin:0;padding:0;background-color:#eef3f1;font-family:Arial,Helvetica,sans-serif;color:#193437"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#eef3f1"><tr><td align="center" style="padding:28px 12px"><table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden"><tr><td style="background:#12383b;padding:26px 32px"><div style="font-size:13px;letter-spacing:2px;color:#72d2b4;font-weight:bold">MNB BEACH RESORT</div><div style="margin-top:8px;color:#d4e5e0;font-size:13px">A little note about your stay</div></td></tr><tr><td style="padding:30px 32px 12px"><div style="font-size:25px;line-height:1.3;font-weight:bold;color:#173b3e">'.$e($title).'</div><p style="margin:13px 0 0;font-size:15px;line-height:1.7;color:#51666a">Hello '.$e($guestName).', '.$e($intro).'</p></td></tr><tr><td style="padding:16px 32px 22px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#1b3b3f;border-radius:10px;padding:8px 18px">'.$details.'</table></td></tr><tr><td style="padding:0 32px 26px"><div style="border-left:4px solid #e9ad5d;background:#fff7eb;padding:14px 16px;border-radius:4px;color:#59472f;font-size:14px;line-height:1.65">'.nl2br($e($detail)).'</div></td></tr><tr><td style="padding:20px 32px;background:#f5f8f6;color:#607477;font-size:13px;line-height:1.7">Warm regards,<br><strong style="color:#193b3e">The MNB Beach Resort Team</strong><br>Contact MNB Beach Resort if you need assistance.</td></tr></table></td></tr></table></body></html><!--RESORT360_PLAIN_ALT-->'.$plain;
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
   $isDesignedEmail=str_starts_with($message['subject'],'Reservation cancellation update - ')||str_starts_with($message['subject'],'Check-in notice - ')||str_starts_with($message['subject'],'Thank you for staying with us - ');
   ($send??[Mailer::class,'sendMessage'])(['email'=>$message['recipient'],'name'=>$message['recipient_name']],$message['subject'],$message['body'],$isDesignedEmail);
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
