<?php
declare(strict_types=1);

final class GuestPortal {
    public static function publicFeedback(int $page = 1): array {
        $from="guest_feedback f JOIN reservations r ON r.id=f.reservation_id WHERE r.status='checked_out'";
        $summary=DB::one("SELECT COUNT(*) count,ROUND(AVG(f.rating),1) average FROM $from");
        $count=(int)$summary['count'];$perPage=3;$pages=max(1,(int)ceil($count/$perPage));$page=min($pages,max(1,$page));
        $base=$count>0?(int)floor($count/$pages):0;$extra=$count%$pages;$size=$base+($page<=$extra?1:0);$offset=($page-1)*$base+min($page-1,$extra);
        $rows=$size?DB::all("SELECT f.rating,f.review,DATE(f.created_at) reviewed_on FROM $from ORDER BY f.created_at DESC,f.id DESC LIMIT $size OFFSET $offset"):[];
        return ['count'=>$count,'average'=>$summary['average'],'rows'=>$rows,'page'=>$page,'pages'=>$pages,'first'=>$count?($offset+1):0,'last'=>$offset+count($rows)];
    }
    public static function extensionRequests(array $u): array {
        self::requireReception($u);
        return DB::all("SELECT e.id,e.reservation_id,e.previous_departure,e.departure,e.extra_nights,e.additional,r.reference booking,g.name guest FROM reservation_extensions e JOIN reservations r ON r.id=e.reservation_id JOIN guests g ON g.id=r.guest_id WHERE e.status='requested' ORDER BY e.created_at,e.id LIMIT 500");
    }
    private static function guestId(array $u): int {
        if (($u['role']??'')!=='guest') throw new HttpError('This page is available to guests only.',403);
        $guest=DB::one('SELECT id FROM guests WHERE user_id=?',[$u['id']]);
        if(!$guest)throw new HttpError('Complete your guest profile before continuing.',409);
        return (int)$guest['id'];
    }
    private static function requireReception(array $u): void {
        if(!in_array($u['role']??'', ['admin','receptionist'],true))throw new HttpError('You do not have access to guest requests.',403);
    }
    public static function requests(array $u,string $kind=''): array {
        if(($u['role']??'')==='guest'){
            $guest=self::guestId($u);$where='q.guest_id=?';$args=[$guest];
        }else{self::requireReception($u);$where='1=1';$args=[];}
        if($kind!==''){$where.=' AND q.request_type=?';$args[]=$kind;}
        return DB::all("SELECT q.id,q.guest_id,q.reservation_id,q.request_type,q.category,q.subject,q.message,q.status,q.response,q.priority,q.preferred_service_at,q.created_at,q.updated_at,EXISTS(SELECT 1 FROM guest_request_attachments a WHERE a.request_id=q.id) has_attachment,g.name guest,r.reference booking FROM guest_requests q JOIN guests g ON g.id=q.guest_id LEFT JOIN reservations r ON r.id=q.reservation_id WHERE $where ORDER BY q.created_at DESC LIMIT 500",$args);
    }
    public static function stayPreferences(array $u): array {
        $guest=self::guestId($u);
        return DB::all("SELECT r.id reservation_id,COALESCE(p.arrival_window,'') arrival_window,COALESCE(p.details_confirmed,0) details_confirmed,COALESCE(p.guidelines_reviewed,0) guidelines_reviewed FROM reservations r LEFT JOIN reservation_guest_preferences p ON p.reservation_id=r.id WHERE r.guest_id=? AND r.status IN ('confirmed','checked_in') ORDER BY r.arrival,r.id",[$guest]);
    }
    public static function updateStayPreferences(array $u,int $id,array $d): void {
        $guest=self::guestId($u);$reservation=DB::one("SELECT id FROM reservations WHERE id=? AND guest_id=? AND status IN ('confirmed','checked_in')",[$id,$guest]);
        if(!$reservation)throw new HttpError('Upcoming stay not found.',404);
        $arrival=field($d,'arrival_window',30,false);$windows=['','before-12','12-14','14-16','16-18','after-18'];
        if(!in_array($arrival,$windows,true))throw new HttpError('Choose one of the listed arrival windows.',422);
        $details=$d['details_confirmed']??false;$guidelines=$d['guidelines_reviewed']??false;
        foreach([$details,$guidelines] as $value)if(!in_array($value,[true,false,0,1,'0','1'],true))throw new HttpError('Checklist values must be true or false.',422);
        DB::run('INSERT INTO reservation_guest_preferences(reservation_id,arrival_window,details_confirmed,guidelines_reviewed) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE arrival_window=VALUES(arrival_window),details_confirmed=VALUES(details_confirmed),guidelines_reviewed=VALUES(guidelines_reviewed)',[$id,$arrival,(int)(bool)$details,(int)(bool)$guidelines]);
    }
    public static function feedback(array $u): array {
        if(($u['role']??'')==='guest'){$guest=self::guestId($u);$where='f.guest_id=?';$args=[$guest];}
        else{self::requireReception($u);$where='1=1';$args=[];}
        return DB::all("SELECT f.id,f.guest_id,f.reservation_id,f.rating,f.review,f.created_at,g.name guest,r.reference booking,r.facility_id,fac.name facility,r.arrival,r.departure FROM guest_feedback f JOIN guests g ON g.id=f.guest_id JOIN reservations r ON r.id=f.reservation_id JOIN facilities fac ON fac.id=r.facility_id WHERE $where ORDER BY f.created_at DESC LIMIT 500",$args);
    }
    public static function announcements(array $u): array {
        if(($u['role']??'')==='admin')return DB::all('SELECT a.*,u.name author FROM announcements a JOIN users u ON u.id=a.created_by ORDER BY a.published_at DESC LIMIT 500');
        if(($u['role']??'')==='guest')return DB::all("SELECT id,title,body,published_at,expires_at FROM announcements WHERE active=1 AND published_at<=NOW() AND (expires_at IS NULL OR expires_at>NOW()) ORDER BY published_at DESC LIMIT 100");
        self::requireReception($u);
        return DB::all("SELECT a.id,a.title,a.body,a.published_at,a.expires_at,u.name author FROM announcements a JOIN users u ON u.id=a.created_by WHERE a.active=1 AND a.published_at<=NOW() AND (a.expires_at IS NULL OR a.expires_at>NOW()) ORDER BY a.published_at DESC LIMIT 100");
    }
    public static function createRequest(array $u,array $d): int {
        $guest=self::guestId($u);$type=choice($d,'request_type',['service','support']);
        $categories=$type==='service'?['assistance','amenity','room_concern','maintenance','schedule','other']:['booking','payment','account','other'];
        $category=choice($d,'category',$categories);$subject=field($d,'subject',150);$message=field($d,'message',1500);
        $priority=choice($d,'priority',['normal','urgent']);$preferred=field($d,'preferred_service_at',16,false);
        if($preferred!==''){$preferredDate=DateTime::createFromFormat('!Y-m-d\TH:i',$preferred);if(!$preferredDate||$preferredDate->format('Y-m-d\TH:i')!==$preferred)throw new HttpError('Choose a valid preferred service date and time.');}
        $reservation=empty($d['reservation_id'])?null:integer($d,'reservation_id');
        if($reservation&&!DB::one('SELECT id FROM reservations WHERE id=? AND guest_id=?',[$reservation,$guest]))throw new HttpError('Choose one of your own reservations.',403);
        DB::run('INSERT INTO guest_requests(guest_id,reservation_id,request_type,category,subject,message,priority,preferred_service_at) VALUES(?,?,?,?,?,?,?,?)',[$guest,$reservation,$type,$category,$subject,$message,$priority,$preferred===''?null:str_replace('T',' ',$preferred).':00']);
        $id=DB::id();$g=DB::one('SELECT name FROM guests WHERE id=?',[$guest]);
        notify_team('Guest '.$type.' request #'.$id.' from '.$g['name'].': '.$subject);
        audit('create','guest_requests',$id,$type.' · '.$subject);
        return $id;
    }
    public static function updateRequest(array $u,int $id,array $d): void {
        $request=DB::one('SELECT q.*,g.user_id FROM guest_requests q JOIN guests g ON g.id=q.guest_id WHERE q.id=?',[$id]);if(!$request)throw new HttpError('Request not found.',404);
        if(($u['role']??'')==='guest'){
            $guest=self::guestId($u);if((int)$request['guest_id']!==$guest)throw new HttpError('Request not found.',404);
            if(($d['action']??'')!=='confirm_resolution')throw new HttpError('Guests can only confirm that a request is resolved.',403);
            if($request['status']!=='in_progress')throw new HttpError('Wait until staff has addressed your request before confirming it.',409);
            DB::run("UPDATE guest_requests SET status='resolved' WHERE id=?",[$id]);
            notify_team('Guest confirmed request #'.$id.' as resolved.');audit('confirm_resolution','guest_requests',$id,'Confirmed by guest');return;
        }
        self::requireReception($u);$status=choice($d,'status',['open','in_progress','resolved','closed','rejected']);$response=field($d,'response',1500,false);
        DB::run('UPDATE guest_requests SET status=?,response=? WHERE id=?',[$status,$response,$id]);
        if($request['user_id'])notify_user((int)$request['user_id'],'Update on your '.$request['request_type'].' request #'.$id.': '.$status.'.');
        audit('update','guest_requests',$id,$status);
    }
    public static function uploadRequestAttachment(array $u,int $id,array $file): void {
        $guest=self::guestId($u);
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??''))throw new HttpError('Choose a JPG, PNG or WebP photo up to 10 MB.');
        if(($file['size']??0)>10485760)throw new HttpError('The photo must be 10 MB or smaller.');
        $bytes=(string)file_get_contents($file['tmp_name']);$info=@getimagesizefromstring($bytes);$mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if(strlen($bytes)>10485760||!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||($info['mime']??'')!==$mime||$info[0]*$info[1]>20000000)throw new HttpError('Upload a valid JPG, PNG or WebP photo up to 10 MB (maximum 20 megapixels).');
        DB::transaction(function()use($guest,$u,$id,$bytes,$mime){
            $request=DB::one('SELECT * FROM guest_requests WHERE id=? FOR UPDATE',[$id]);if(!$request||(int)$request['guest_id']!==$guest)throw new HttpError('Request not found.',404);
            if(!in_array($request['status'],['open','in_progress'],true))throw new HttpError('Photos can only be added to an active request.',409);
            DB::run('INSERT INTO guest_request_attachments(request_id,image_data,image_mime,uploaded_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE image_data=VALUES(image_data),image_mime=VALUES(image_mime),uploaded_by=VALUES(uploaded_by),uploaded_at=NOW()',[$id,$bytes,$mime,$u['id']]);
            audit('attach_photo','guest_requests',$id,'Guest attached a service request photo.');
        });
    }
    public static function requestAttachment(array $u,int $id): array {
        if(($u['role']??'')==='guest'){$guest=self::guestId($u);$request=DB::one('SELECT guest_id FROM guest_requests WHERE id=?',[$id]);if(!$request||(int)$request['guest_id']!==$guest)throw new HttpError('Request not found.',404);}
        else{self::requireReception($u);if(!DB::one('SELECT id FROM guest_requests WHERE id=?',[$id]))throw new HttpError('Request not found.',404);}
        $image=DB::one('SELECT image_data,image_mime FROM guest_request_attachments WHERE request_id=?',[$id]);if(!$image)throw new HttpError('No photo was attached to this request.',404);return $image;
    }
    public static function createFeedback(array $u,array $d): int {
        $guest=self::guestId($u);$reservation=integer($d,'reservation_id');$rating=integer($d,'rating',1,5);$review=field($d,'review',1500,false);
        $booking=DB::one("SELECT id FROM reservations WHERE id=? AND guest_id=? AND status='checked_out'",[$reservation,$guest]);
        if(!$booking)throw new HttpError('Feedback is available after a completed stay.',409);
        if(DB::one('SELECT id FROM guest_feedback WHERE reservation_id=?',[$reservation]))throw new HttpError('Feedback was already submitted for this stay.',409);
        DB::run('INSERT INTO guest_feedback(guest_id,reservation_id,rating,review) VALUES(?,?,?,?)',[$guest,$reservation,$rating,$review]);
        $id=DB::id();$g=DB::one('SELECT name FROM guests WHERE id=?',[$guest]);notify_team('New '.$rating.'-star guest feedback from '.$g['name'].' for reservation #'.$reservation.'.');audit('create','guest_feedback',$id,'Rating '.$rating);return $id;
    }
    public static function issueEmailFeedbackToken(int $reservation): string {
        $token=bin2hex(random_bytes(32));
        DB::run('INSERT INTO guest_feedback_email_tokens(reservation_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))',[$reservation,hash('sha256',$token)]);
        return $token;
    }
    public static function emailFeedbackDetails(string $token): array {
        if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new HttpError('This feedback link is invalid or expired.',404);
        $row=DB::one("SELECT t.reservation_id,t.expires_at,g.name guest,f.name facility,r.arrival,r.departure FROM guest_feedback_email_tokens t JOIN reservations r ON r.id=t.reservation_id JOIN guests g ON g.id=r.guest_id JOIN facilities f ON f.id=r.facility_id WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>NOW() AND r.status='checked_out' AND NOT EXISTS(SELECT 1 FROM guest_feedback x WHERE x.reservation_id=r.id)", [hash('sha256',$token)]);
        if(!$row)throw new HttpError('This feedback link was already used, has expired, or is no longer available.',404);
        return $row;
    }
    public static function submitEmailFeedback(string $token,int $rating,string $review): int {
        if(!preg_match('/^[a-f0-9]{64}$/',$token)||$rating<1||$rating>5)throw new HttpError('The feedback link or rating is invalid.',422);
        $review=field(['review'=>$review],'review',1500,false);
        return DB::transaction(function()use($token,$rating,$review){
            $item=DB::one("SELECT t.reservation_id,r.guest_id FROM guest_feedback_email_tokens t JOIN reservations r ON r.id=t.reservation_id WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>NOW() AND r.status='checked_out' FOR UPDATE",[hash('sha256',$token)]);
            if(!$item||DB::one('SELECT id FROM guest_feedback WHERE reservation_id=?',[$item['reservation_id']]))throw new HttpError('This feedback link was already used, has expired, or is no longer available.',409);
            DB::run('INSERT INTO guest_feedback(guest_id,reservation_id,rating,review) VALUES(?,?,?,?)',[$item['guest_id'],$item['reservation_id'],$rating,$review]);
            DB::run('UPDATE guest_feedback_email_tokens SET used_at=NOW() WHERE reservation_id=?',[$item['reservation_id']]);
            $id=DB::id();$g=DB::one('SELECT name FROM guests WHERE id=?',[$item['guest_id']]);notify_team('New '.$rating.'-star guest feedback from '.$g['name'].' for reservation #'.$item['reservation_id'].'.');audit('create','guest_feedback',$id,'Email link rating '.$rating);return $id;
        });
    }
    public static function createAnnouncement(array $u,array $d): int {
        if(($u['role']??'')!=='admin')throw new HttpError('Only an administrator can publish resort announcements.',403);
        $title=field($d,'title',150);$body=field($d,'body',5000);$expires=field($d,'expires_at',19,false);
        if($expires!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$expires))throw new HttpError('Choose a valid announcement expiry.');
        DB::run('INSERT INTO announcements(title,body,expires_at,created_by) VALUES(?,?,?,?)',[$title,$body,$expires===''?null:str_replace('T',' ',$expires).':00',$u['id']]);
        $id=DB::id();audit('publish','announcements',$id,$title);return $id;
    }
    public static function archiveAnnouncement(array $u,int $id): void {
        if(($u['role']??'')!=='admin')throw new HttpError('Only an administrator can manage resort announcements.',403);
        $row=DB::one('SELECT id FROM announcements WHERE id=?',[$id]);if(!$row)throw new HttpError('Announcement not found.',404);
        DB::run('UPDATE announcements SET active=0 WHERE id=?',[$id]);audit('archive','announcements',$id);
    }
}
