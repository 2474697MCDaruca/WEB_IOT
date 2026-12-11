<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
try {
    $route=$_GET['route']??'session';$method=$_SERVER['REQUEST_METHOD'];
    if($route==='email-feedback-amp'){
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('Vary: AMP-Email-Sender, Origin');
        $config=require dirname(__DIR__, 2).'/config/config.php';$trusted=strtolower(trim((string)$config['smtp_from']));$ampSender=strtolower(trim((string)($_SERVER['HTTP_AMP_EMAIL_SENDER']??'')));$origin=(string)($_SERVER['HTTP_ORIGIN']??'');$source=strtolower(trim((string)($_GET['__amp_source_origin']??'')));
        $v2=$ampSender!==''&&$trusted!==''&&hash_equals($trusted,$ampSender);
        $v1=$ampSender===''&&$source!==''&&$trusted!==''&&hash_equals($trusted,$source)&&preg_match('#^https://(?:mail\.google\.com|[a-z0-9-]+\.cdn\.ampproject\.org)$#i',$origin);
        if($v2)header('AMP-Email-Allow-Sender: '.$config['smtp_from']);
        elseif($v1){header('Access-Control-Allow-Origin: '.$origin);header('Access-Control-Expose-Headers: AMP-Access-Control-Allow-Source-Origin');header('AMP-Access-Control-Allow-Source-Origin: '.$config['smtp_from']);}
        else{http_response_code(403);echo json_encode(['message'=>'Email sender verification failed.']);exit;}
        if($method==='OPTIONS'){header('Access-Control-Allow-Methods: POST, OPTIONS');header('Access-Control-Allow-Headers: Content-Type, AMP-Email-Sender');http_response_code(204);exit;}
        if($method!=='POST'){http_response_code(405);header('Allow: POST, OPTIONS');echo json_encode(['message'=>'POST required.']);exit;}
        try{$d=$_POST;$id=GuestPortal::submitEmailFeedback(field($_GET,'token',64),integer($d,'rating',1,5),field($d,'review',1500,false));echo json_encode(['message'=>'Thank you! Your feedback has been added.','id'=>$id],JSON_THROW_ON_ERROR);}
        catch(HttpError $e){http_response_code($e->status);echo json_encode(['message'=>$e->getMessage()],JSON_THROW_ON_ERROR);}
        catch(Throwable $e){error_log((string)$e);http_response_code(500);echo json_encode(['message'=>'We could not save your feedback. Please try again later.']);}
        exit;
    }
    if(!in_array($method,['GET','POST','PATCH','DELETE'],true))throw new HttpError('Method not allowed.',405);
    if($route==='email-feedback'&&in_array($method,['GET','POST'],true)){
        header('Content-Type: text/html; charset=utf-8');
        $feedbackToken=(string)($method==='POST'?($_POST['token']??''):($_GET['token']??''));
        $feedbackRating=(int)($method==='POST'?($_POST['rating']??0):($_GET['rating']??0));
        $emailFeedbackData=null;$emailFeedbackError='';$emailFeedbackSuccess=false;
        if($method==='POST'){
            if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf_token']??'')))$emailFeedbackError='Security check expired. Please reopen the link from your email.';
            else try{GuestPortal::submitEmailFeedback($feedbackToken,$feedbackRating,(string)($_POST['review']??''));$emailFeedbackSuccess=true;}catch(HttpError $e){$emailFeedbackError=$e->getMessage();}catch(Throwable $e){error_log((string)$e);$emailFeedbackError='We could not save your feedback. Please try again later.';}
        }
        if(!$emailFeedbackSuccess&&!$emailFeedbackError)try{$emailFeedbackData=GuestPortal::emailFeedbackDetails($feedbackToken);}catch(HttpError $e){$emailFeedbackError=$e->getMessage();}
        require dirname(__DIR__, 2).'/views/email-feedback.php';exit;
    }
    if($route==='csrf'&&$method==='GET')json_response(['csrf'=>$_SESSION['csrf']]);
    if($method!=='GET')csrf();
    if($route==='login'&&$method==='POST')json_response(Auth::login(body()),'Signed in.');
    if($route==='register'&&$method==='POST')json_response(Auth::register(body()),'Account created. You can sign in now.',201);
    if($route==='reset-request'&&$method==='POST'){Auth::requestPasswordReset(body());json_response([],'If an active account uses that email, a verification code has been sent.');}
    if($route==='reset-email'&&$method==='POST'){Auth::resetWithEmailCode(body());json_response([],'Password reset. Sign in with your new password.');}
    if($route==='reset'&&$method==='POST'){Auth::reset(body());json_response([],'Password reset. Sign in with your new password.');}
    if($route==='demo-inspect'&&$method==='POST')json_response(DemoPayments::inspect(field(body(),'token',64)));
    if($route==='demo-complete'&&$method==='POST')json_response(DemoPayments::complete(body()),'Demo payment received. No real money was charged.');
    if($route==='demo-proof'&&$method==='POST'){DemoPayments::uploadProof(field($_POST,'token',64),$_FILES['proof']??[]);json_response([],'Screenshot uploaded.');}
    $u=Auth::user();
    if($route==='facility-photo'&&$method==='POST')json_response(Resort::uploadFacilityPhoto($u,$_FILES['photo']??[]),'Facility photo uploaded.');
    if($route==='request-attachment'&&$method==='POST'){GuestPortal::uploadRequestAttachment($u,integer($_POST,'id'),$_FILES['photo']??[]);json_response([],'Request photo attached.');}
    if($route==='request-attachment'&&$method==='GET'){$image=GuestPortal::requestAttachment($u,integer($_GET,'id'));header('Content-Type: '.$image['image_mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Disposition: inline; filename=request-photo.'.(['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$image['image_mime']]));echo $image['image_data'];exit;}
    if($route==='guest-portal'){
        $resource=field($_GET,'resource',30);
        if($method==='GET'){
            if($resource==='extension-requests')json_response(GuestPortal::extensionRequests($u));
            if($resource==='requests')json_response(GuestPortal::requests($u,isset($_GET['type'])?choice($_GET,'type',['service','support']):''));
            if($resource==='stay-preferences')json_response(GuestPortal::stayPreferences($u));
            if($resource==='feedback')json_response(GuestPortal::feedback($u));
            if($resource==='announcements')json_response(GuestPortal::announcements($u));
            throw new HttpError('Guest portal resource not found.',404);
        }
        if($method==='POST'){
            $d=body();
            if($resource==='requests')json_response(['id'=>GuestPortal::createRequest($u,$d)],'Request sent.',201);
            if($resource==='feedback')json_response(['id'=>GuestPortal::createFeedback($u,$d)],'Feedback submitted.',201);
            if($resource==='announcements')json_response(['id'=>GuestPortal::createAnnouncement($u,$d)],'Announcement published.',201);
            throw new HttpError('Guest portal resource not found.',404);
        }
        if($method==='PATCH'){
            $id=integer($_GET,'id');$d=body();
            if($resource==='requests'){GuestPortal::updateRequest($u,$id,$d);json_response([],'Request updated.');}
            if($resource==='stay-preferences'){GuestPortal::updateStayPreferences($u,$id,$d);json_response([],'Pre-arrival preferences saved.');}
            if($resource==='announcements'&&($d['action']??'')==='archive'){GuestPortal::archiveAnnouncement($u,$id);json_response([],'Announcement archived.');}
            throw new HttpError('Guest portal resource not found.',404);
        }
    }
    if($route==='facility-dates'&&$method==='GET')json_response(Resort::facilityDates($u,$_GET));
    if($route==='reschedule-availability'&&$method==='GET')json_response(Reschedules::availability($u,integer($_GET,'reservation_id'),$_GET));
    if($route==='payment-proof'&&$method==='POST'){CashPayments::uploadProof($u,integer($_POST,'id'),$_FILES['proof']??[]);json_response([],'Payment receipt uploaded for verification.');}
    if($route==='payment-proof'&&$method==='GET'){$id=integer($_GET,'id');$rows=Resort::list($u,'cash_requests',['id'=>$id])['rows'];if(!$rows)throw new HttpError('Payment slip not found.',404);if($rows[0]['status']==='paid'){header('Location: cash-slip.php?id='.$id,true,303);exit;}$proof=CashPayments::proof($u,$id);header('Content-Type: '.$proof['proof_mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Disposition: inline; filename=payment-proof.'.(['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$proof['proof_mime']]));echo $proof['proof_data'];exit;}
    if($route==='demo-start'&&$method==='POST'){$d=body();json_response(DemoPayments::start($u,integer($d,'id'),$d));}
    if ($route === 'sea-level' && $method === 'GET') {
        Auth::require($u, 'devices.manage');
        $rows = DB::all("SELECT d.id device_id,d.sensor_type,d.active,d.name,s.received_at,s.raw_value,
            CASE WHEN s.water_level='normal' THEN 'NORMAL' WHEN s.water_level='rising' THEN 'RISING'
                 WHEN s.water_level='high' THEN 'HIGH' WHEN s.water_level='low' THEN 'Low'
                 WHEN s.level_m IS NOT NULL THEN CONCAT(s.level_m,' m') END water_level,
            CASE WHEN d.active=0 THEN 'disabled' WHEN s.received_at IS NULL THEN 'no_data'
                 WHEN TIMESTAMPDIFF(SECOND,s.received_at,NOW()) > d.stale_minutes*60
                 THEN 'stale' ELSE 'online' END status
            FROM devices d LEFT JOIN sea_level_latest s ON s.device_id=d.id
            WHERE d.sensor_type='sea_level' OR (d.active=1 AND s.device_id IS NOT NULL)
            ORDER BY s.received_at DESC,d.id");
        json_response(['rows'=>$rows]);
    }
    if ($route === 'sea-level-history' && $method === 'GET') {
        Auth::require($u, 'devices.manage');
        $deviceId = integer($_GET, 'device_id', 1);
        $from = field($_GET, 'from', 10);
        $to = field($_GET, 'to', 10);
        $validDate = static function (string $date): bool {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            return $parsed !== false && $parsed->format('Y-m-d') === $date;
        };
        if (!$validDate($from) || !$validDate($to) || $from > $to) throw new HttpError('Choose a valid date range.');
        $rows = DB::all("SELECT received_at,water_level,raw_value,level_m FROM sea_level_readings
            WHERE device_id=? AND received_at>=? AND received_at<DATE_ADD(?,INTERVAL 1 DAY)
            ORDER BY received_at ASC,id ASC LIMIT 5000", [$deviceId,$from,$to]);
        json_response(['rows'=>$rows]);
    }
    if ($route === 'device-delete' && $method === 'POST') {
        Auth::require($u, 'devices.manage');
        $id = integer(body(), 'id');
        DB::transaction(function () use ($id) {
            if (!DB::one('SELECT id FROM devices WHERE id=? FOR UPDATE', [$id])) {
                throw new HttpError('Device not found.', 404);
            }
            DB::run('DELETE FROM readings WHERE device_id=?', [$id]);
            DB::run('DELETE FROM devices WHERE id=?', [$id]);
            audit('deleted', 'devices', $id);
        });
        json_response([], 'Device deleted.');
    }
    if($route==='session'&&$method==='GET')json_response(['user'=>$u,'csrf'=>$_SESSION['csrf'],'guest'=>DB::one('SELECT phone,address FROM guests WHERE user_id=?',[$u['id']])]);
    if($route==='logout'&&$method==='POST'){audit('logout','users',$u['id']);$_SESSION=[];session_destroy();setcookie(session_name(),'',time()-3600,'/');json_response([],'Signed out.');}
    if($route==='profile'&&$method==='PATCH'){Auth::profile($u,body());json_response([],'Profile updated.');}
    if($route==='dashboard'&&$method==='GET')json_response(Resort::dashboard($u));
    if($route==='lookups'&&$method==='GET')json_response(Resort::lookups($u));
    if($route==='availability'&&$method==='GET'){if($u['role']!=='guest')Auth::require($u,'reservations.manage');json_response(Resort::availability($_GET,$u));}
    if($route==='calendar'&&$method==='GET')json_response(Resort::calendar($u,$_GET));
    if($route==='trend'&&$method==='GET')json_response(Resort::trend($u,$_GET));
    if($route==='report'&&$method==='GET'){
        Auth::require($u,'reports.read');$m=choice($_GET,'module',['reservations','payments','maintenance','readings','facilities']);
        $full=($_GET['full']??'')==='1';$q=array_diff_key($_GET,['page'=>1]);$q['summary']='1';$q['per_page']=100;
        $result=Resort::list($u,$m,$q,$full);
        if($full&&$result['total']>10000)throw new HttpError('Narrow your report to 10,000 records or fewer before printing.');
        json_response($result);
    }
    if($route==='reset-issue'&&$method==='POST'){Auth::require($u,'users.manage');$d=body();$token=DB::transaction(fn()=>Auth::issueReset(integer($d,'id')));json_response(['token'=>$token],'Reset code valid for 30 minutes. Hand it only to the verified account holder.');}
    if($route==='device-key'&&$method==='POST'){Auth::require($u,'devices.manage');$id=integer(body(),'id');$key=bin2hex(random_bytes(32));DB::transaction(function()use($id,$key){if(!DB::one('SELECT id FROM devices WHERE id=? FOR UPDATE',[$id]))throw new HttpError('Device not found.',404);DB::run('UPDATE devices SET key_hash=? WHERE id=?',[hash('sha256',$key),$id]);audit('key_rotated','devices',$id);});json_response(['device_key'=>$key],'Copy this key now. The previous key is revoked.');}
    if($route==='notifications-read'&&$method==='POST'){
        $d=body();$where='user_id=? AND read_at IS NULL';$args=[$u['id']];
        if(isset($d['id'])){$where.=' AND id=?';$args[]=integer($d,'id');}
        DB::run("UPDATE notifications SET read_at=NOW() WHERE $where",$args);json_response([],'Notifications marked as read.');
    }
    if($route==='records'){
        $m=field($_GET,'module',30);Resort::access($u,$m);$id=isset($_GET['id'])?integer($_GET,'id'):null;
        if($method==='GET'){
            $result=Resort::list($u,$m,$_GET);
            if($id){if(!$result['rows'])throw new HttpError('Record not found.',404);$row=$result['rows'][0];if($m==='cash_requests'){$row['payment_options']=CashPayments::options();$row['demo_enabled']=DemoPayments::enabled();}if($m==='guests')$row['history']=Resort::list($u,'reservations',['guest_id'=>$id,'per_page'=>100])['rows'];if($m==='reservations'){$row['reschedule_requests']=DB::all('SELECT * FROM reschedule_requests WHERE reservation_id=? ORDER BY id DESC', [$id]);$row['email_updates']=DB::all('SELECT id,subject,status,attempts,sent_at,created_at FROM reservation_emails WHERE reservation_id=? ORDER BY id DESC LIMIT 5',[$id]);$row['ledger']=DB::all('SELECT id,amount,method,reference,voided_at,void_reason,created_at FROM payments WHERE reservation_id=? ORDER BY id DESC',[$id]);if(Auth::can($u,'payments.manage')){$row['cancellation_settlement']=DB::one('SELECT * FROM cancellation_settlements WHERE reservation_id=?',[$id]);$row['cancellation_refunds']=DB::all('SELECT id,amount,method,reference,notes,recorded_by,created_at FROM cancellation_refunds WHERE reservation_id=? ORDER BY id',[$id]);}}json_response($row);}
            json_response($result);
        }
        $d=body();
        if($method==='POST')json_response(Resort::save($u,$m,$d),'Record created.',201);
        if(!$id)throw new HttpError('Record ID required.',400);
        if($method==='DELETE'){Resort::archive($u,$m,$id,false);json_response([],'Record archived.');}
        if($method==='PATCH'){
            $action=$d['action']??'save';
            if($m==='reservations'&&in_array($action,['quote_extension','extend_stay','request_extension','reject_extension'],true))json_response(Resort::extendStay($u,$id,$d),'Extension processed.');
            if($action==='restore'){Resort::archive($u,$m,$id,true);json_response([],'Record restored.');}
            if($m==='reservations'&&in_array($action,['request_reschedule','quote_reschedule','accept_reschedule','reject_reschedule'],true))json_response(Reschedules::act($u,$id,$d),'Reschedule updated.');if($m==='reservations'&&$action==='status'){Resort::reservationStatus($u,$id,$d);json_response([],'Reservation status updated.');}if($m==='reservations'&&in_array($action,['settlement-retain','settlement-refund'],true)){Resort::settleGuestCancellation($u,$id,$d);json_response([],'Cancellation settlement recorded.');}
            if($m==='cash_requests')json_response(CashPayments::act($u,$id,$d),'Payment slip updated.');
            if($m==='payments'&&$action==='void'){Resort::voidPayment($u,$id,$d);json_response([],'Payment voided.');}
            json_response(Resort::save($u,$m,$d,$id),'Record updated.');
        }
    }
    throw new HttpError('Endpoint or method not found.',404);
} catch(Throwable $e){fail_response($e);}
