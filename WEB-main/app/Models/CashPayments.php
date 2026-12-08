<?php
declare(strict_types=1);

final class CashPayments {
    public const POLICY = 'If you cancel, half of the payments recorded for your booking is refundable and half is retained. Reception must send and record the refund manually; it is not automatic. Resort-initiated cancellations are handled separately by reception.';
    public static function options(): array {
        $options=require dirname(__DIR__, 2).'/config/payment_options.php';
        foreach($options as &$option){
            $path=$option['qr_path'];
            $file=realpath(dirname(__DIR__, 2).'/'.$path);
            $root=realpath(dirname(__DIR__, 2).'/assets/img').DIRECTORY_SEPARATOR;
            $option['available']=$path!=='' && $file && str_starts_with($file,$root)
                && preg_match('/\.(png|jpe?g|webp)$/i',$file);
            if(!$option['available'])$option['qr_path']='';
        }
        return $options;
    }

    public static function selectMethod(array $u,int $id,array $d): array {
        $provider=choice($d,'provider',['cash','gcash','maya','bank']);
        $plan=choice($d,'payment_plan',['full','half']);
        $reference=$provider==='cash'?'':field($d,'transaction_reference',100,false);
        if($u['role']==='guest'&&!in_array($d['accept_policy']??false,[true,1,'1'],true))throw new HttpError('Please acknowledge the cancellation policy before continuing.');
        $options=self::options();
        if($provider!=='cash'&&!$options[$provider]['available'])throw new HttpError('The resort has not added its QR for this payment option yet. Please contact reception.',409);
        return DB::transaction(function()use($u,$id,$provider,$options,$plan,$reference){
            $stub=DB::one('SELECT reservation_id FROM cash_requests WHERE id=?',[$id]);
            if(!$stub)throw new HttpError('Payment slip not found.',404);
            $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$stub['reservation_id']]);
            $slip=DB::one('SELECT * FROM cash_requests WHERE id=? FOR UPDATE',[$id]);
            $g=DB::one('SELECT user_id FROM guests WHERE id=?',[$slip['guest_id']]);
            if($u['role']==='guest'){
                if((int)$g['user_id']!==(int)$u['id'])throw new HttpError('Payment slip not found.',404);
            }else Auth::require($u,'payments.manage');
            if($slip['state']!=='pending')throw new HttpError('Only pending payments can be changed.',409);
            $balance=self::balance($r);$total=money_cents($r['total']);$paid=$total-$balance;
            $amount=$plan==='half'?min($balance,max(0,intdiv($total+1,2)-$paid)):$balance;
            if($amount<=0)throw new HttpError('The 50% reservation fee is already covered. Choose Full payment to settle the remaining balance.');
            $method=$provider==='cash'?'cash':$options[$provider]['method'];
            if($slip['transaction_reference']!==''&&($slip['transaction_reference']!==$reference||$slip['payment_provider']!==$provider||money_cents($slip['amount'])!==$amount))throw new HttpError('A transaction reference is already submitted. Contact reception if it needs correction.',409);
            DB::run('UPDATE cash_requests SET amount=?,payment_plan=?,payment_method=?,payment_provider=?,transaction_reference=?,policy_accepted_at=NOW() WHERE id=?',[decimal($amount),$plan,$method,$provider==='cash'?'':$provider,$reference,$id]);
            audit('payment_method_selected','cash_requests',$id,$provider.($reference!==''?' reference submitted':''));
            return ['id'=>$id];
        });
    }
    public static function uploadProof(array $u,int $id,array $file): void {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??''))throw new HttpError('Choose a JPG, PNG or WebP payment screenshot up to 2 MB.');
        if(($file['size']??0)>41943040)throw new HttpError('The image must be 40 MB or smaller.');
        $bytes=(string)file_get_contents($file['tmp_name']);$info=@getimagesizefromstring($bytes);$mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if(strlen($bytes)>41943040||!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||($info['mime']??'')!==$mime||$info[0]*$info[1]>40000000)throw new HttpError('Upload a valid JPG, PNG or WebP image under 40 MB (maximum 40 megapixels).');
        foreach(self::options() as $option){
            if(empty($option['available']))continue;
            $qr=@file_get_contents(dirname(__DIR__, 2).'/'.$option['qr_path']);
            if($qr!==false&&hash_equals(hash('sha256',$qr,true),hash('sha256',$bytes,true)))throw new HttpError('This is the resort payment QR, not a payment receipt. Upload the GCash transaction receipt after you complete the transfer.');
        }
        // Keep proof images outside the public project root; the database stores only a small file reference.
        $proofDir=dirname(__DIR__, 2).'/storage/payment-proofs';
        if(!is_dir($proofDir)&&!mkdir($proofDir,0700,true)&&!is_dir($proofDir))throw new HttpError('The payment proof folder could not be created.',500);
        if(!is_writable($proofDir))throw new HttpError('The payment proof folder is not writable.',500);
        $storedName='';$oldStoredName='';$extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];
        try{
            DB::transaction(function()use($u,$id,$bytes,$mime,$proofDir,$extension,&$storedName,&$oldStoredName){
                $stub=DB::one('SELECT reservation_id FROM cash_requests WHERE id=?',[$id]);if(!$stub)throw new HttpError('Payment slip not found.',404);
                DB::one('SELECT id FROM reservations WHERE id=? FOR UPDATE',[$stub['reservation_id']]);
                $slip=DB::one('SELECT * FROM cash_requests WHERE id=? FOR UPDATE',[$id]);
                $guest=DB::one('SELECT user_id FROM guests WHERE id=?',[$slip['guest_id']]);
                if($u['role']==='guest'){if((int)$guest['user_id']!==(int)$u['id'])throw new HttpError('Payment slip not found.',404);}
                else Auth::require($u,'payments.manage');
                if($slip['state']!=='pending')throw new HttpError('Only pending payments can receive a screenshot.',409);
                if($slip['payment_method']==='cash'||!in_array($slip['payment_provider'],['gcash','maya','bank'],true))throw new HttpError('Choose an e-payment method before uploading proof.',409);
                $existing=DB::one('SELECT proof_data FROM cash_request_proofs WHERE slip_id=? FOR UPDATE',[$id]);
                if($existing&&preg_match('/^FILE:(cash-'.(int)$id.'-[a-f0-9]{24}\\.(?:jpg|png|webp))$/',$existing['proof_data'],$match))$oldStoredName=$match[1];
                $storedName='cash-'.(int)$id.'-'.bin2hex(random_bytes(12)).'.'.$extension;
                if(file_put_contents($proofDir.'/'.$storedName,$bytes,LOCK_EX)!==strlen($bytes))throw new HttpError('The screenshot could not be saved. Check storage space and try again.',500);
                @chmod($proofDir.'/'.$storedName,0600);
                DB::run('INSERT INTO cash_request_proofs(slip_id,proof_data,proof_mime,uploaded_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE proof_data=VALUES(proof_data),proof_mime=VALUES(proof_mime),uploaded_by=VALUES(uploaded_by),uploaded_at=NOW()',[$id,'FILE:'.$storedName,$mime,$u['id']]);
                audit('payment_proof_uploaded','cash_requests',$id,'E-payment proof uploaded for reception verification.');
                notify_team($slip['reference'].': payment screenshot uploaded. Verify the actual funds received before recording payment.');
            });
        }catch(Throwable $e){if($storedName!=='')@unlink($proofDir.'/'.$storedName);throw $e;}
        if($oldStoredName!=='')@unlink($proofDir.'/'.$oldStoredName);
    }
    public static function proof(array $u,int $id): array {
        $rows=Resort::list($u,'cash_requests',['id'=>$id])['rows'];if(!$rows)throw new HttpError('Payment not found.',404);
        $proof=DB::one('SELECT proof_data,proof_mime FROM cash_request_proofs WHERE slip_id=?',[$id]);
        if($proof&&str_starts_with((string)$proof['proof_data'],'FILE:')){
            $name=substr((string)$proof['proof_data'],5);
            if(!preg_match('/^cash-'.(int)$id.'-[a-f0-9]{24}\\.(?:jpg|png|webp)$/',$name))throw new HttpError('The stored payment proof reference is invalid.',500);
            $data=@file_get_contents(dirname(__DIR__, 2).'/storage/payment-proofs/'.$name);
            if($data===false)throw new HttpError('The payment screenshot file is missing from private storage.',500);
            $proof['proof_data']=$data;
        }
        if(!$proof&&$rows[0]['payment_id'])$proof=DB::one("SELECT proof_data,proof_mime FROM demo_payment_sessions WHERE slip_id=? AND payment_id=? AND state='paid' AND proof_data IS NOT NULL ORDER BY id DESC LIMIT 1",[$id,$rows[0]['payment_id']]);
        if(!$proof)throw new HttpError('No payment proof was uploaded.',404);return $proof;
    }
    public const STATUS = "CASE WHEN t.state='paid' AND p.voided_at IS NOT NULL THEN 'voided' ELSE t.state END";
    public const FROM = 'cash_requests t JOIN reservations r ON r.id=t.reservation_id JOIN guests g ON g.id=t.guest_id LEFT JOIN payments p ON p.id=t.payment_id LEFT JOIN users collector ON collector.id=p.recorded_by';
    public const COLUMNS = "t.*,r.reference booking,t.guest_name guest,r.status booking_status,r.total booking_total,COALESCE((SELECT SUM(paid.amount) FROM payments paid WHERE paid.reservation_id=r.id AND paid.voided_at IS NULL),0) paid,COALESCE(p.is_demo,0) is_demo,(EXISTS(SELECT 1 FROM cash_request_proofs cp WHERE cp.slip_id=t.id) OR EXISTS(SELECT 1 FROM demo_payment_sessions ds WHERE ds.slip_id=t.id AND ds.payment_id=t.payment_id AND ds.proof_data IS NOT NULL)) has_payment_proof,p.created_at received_at,p.voided_at,p.void_reason,collector.name received_by";

    private static function balance(array $r): int {
        if (!in_array($r['status'],['pending','confirmed','checked_in','checked_out'],true)) {
            throw new HttpError('This booking is closed. A payment cannot be requested or received.',409);
        }
        $paid=DB::one('SELECT COALESCE(SUM(amount),0) paid FROM payments WHERE reservation_id=? AND voided_at IS NULL',[$r['id']]);
        return money_cents($r['total'])-money_cents($paid['paid']);
    }

    public static function create(array $u,array $d): array {
        Auth::require($u,'payments.manage');
        $rid=integer($d,'reservation_id');$amount=money_cents($d['amount']??'');$notes=field($d,'notes',500,false);
        if($amount<=0)throw new HttpError('Enter a cash amount greater than zero.');
        return DB::transaction(function()use($u,$rid,$amount,$notes){
            $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$rid]);
            if(!$r)throw new HttpError('Reservation not found.',404);
            if($amount>self::balance($r))throw new HttpError('The requested amount exceeds the current balance. Refresh the booking.');
            $existing=DB::one("SELECT reference FROM cash_requests WHERE reservation_id=? AND state='pending'",[$rid]);
            if($existing)throw new HttpError('A pending slip already exists: '.$existing['reference'].'. Open it or cancel it before generating another.',409);
            $g=DB::one('SELECT name,user_id FROM guests WHERE id=?',[$r['guest_id']]);
            $f=DB::one('SELECT name FROM facilities WHERE id=?',[$r['facility_id']]);
            $ref='CASH-'.strtoupper(bin2hex(random_bytes(6)));
            DB::run('INSERT INTO cash_requests(reference,reservation_id,guest_id,guest_name,facility_name,arrival,departure,total_at_issue,amount,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$ref,$rid,$r['guest_id'],$g['name'],$f['name'],$r['arrival'],$r['departure'],$r['total'],decimal($amount),$notes,$u['id']]);
            $id=DB::id();audit('generated','cash_requests',$id,$ref.' for '.$r['reference']);
            if($g['user_id'])notify_user((int)$g['user_id'],$ref.' for '.$r['reference'].': pay PHP '.decimal($amount).' in cash at reception. Open Payment to view your slip.');
            return ['id'=>$id,'reference'=>$ref];
        });
    }

    // Caller holds the reservation lock inside a transaction.
    public static function ensureConfirmed(array $r,int $actorId): ?array {
        if(!in_array($r['status'],['confirmed','checked_in'],true))return null;
        $amount=self::balance($r);
        if($amount<=0)return null;
        $existing=DB::one("SELECT id,reference FROM cash_requests WHERE reservation_id=? AND state='pending'",[$r['id']]);
        if($existing)return $existing;
        $g=DB::one('SELECT name,user_id FROM guests WHERE id=?',[$r['guest_id']]);
        $f=DB::one('SELECT name FROM facilities WHERE id=?',[$r['facility_id']]);
        $ref='CASH-'.strtoupper(bin2hex(random_bytes(6)));
        DB::run('INSERT INTO cash_requests(reference,reservation_id,guest_id,guest_name,facility_name,arrival,departure,total_at_issue,amount,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$ref,$r['id'],$r['guest_id'],$g['name'],$f['name'],$r['arrival'],$r['departure'],$r['total'],decimal($amount),'Payment due for confirmed reservation.',$actorId]);
        $id=DB::id();
        audit('generated','cash_requests',$id,'Automatic payment slip for '.$r['reference']);
        if($g['user_id'])notify_user((int)$g['user_id'],$ref.' for '.$r['reference'].': PHP '.decimal($amount).' is due. Open Payment to view your slip and pay at reception.');
        return ['id'=>$id,'reference'=>$ref];
    }

    // Create a guest-facing 50% slip as soon as a pending reservation is submitted.
    public static function ensureBookingSlip(array $r,int $actorId): ?array {
        if($r['status']!=='pending')return null;
        $existing=DB::one("SELECT id,reference FROM cash_requests WHERE reservation_id=? AND state='pending'",[$r['id']]);
        if($existing)return $existing;
        $total=money_cents($r['total']);
        $paid=money_cents(DB::one('SELECT COALESCE(SUM(amount),0) paid FROM payments WHERE reservation_id=? AND voided_at IS NULL',[$r['id']])['paid']);
        $amount=min($total-$paid,max(0,intdiv($total+1,2)-$paid));
        if($amount<=0)return null;
        $g=DB::one('SELECT name,user_id FROM guests WHERE id=?',[$r['guest_id']]);
        $f=DB::one('SELECT name FROM facilities WHERE id=?',[$r['facility_id']]);
        $ref='CASH-'.strtoupper(bin2hex(random_bytes(6)));
        DB::run('INSERT INTO cash_requests(reference,reservation_id,guest_id,guest_name,facility_name,arrival,departure,total_at_issue,amount,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$ref,$r['id'],$r['guest_id'],$g['name'],$f['name'],$r['arrival'],$r['departure'],$r['total'],decimal($amount),'50% reservation fee for pending booking.',$actorId]);
        $id=DB::id();
        audit('generated','cash_requests',$id,'Initial reservation fee for '.$r['reference']);
        if($g['user_id'])notify_user((int)$g['user_id'],$ref.' for '.$r['reference'].': 50% reservation fee of PHP '.decimal($amount).' is ready.');
        return ['id'=>$id,'reference'=>$ref];
    }

    public static function act(array $u,int $id,array $d): array {
        if(($d['action']??'')==='select_method')return self::selectMethod($u,$id,$d);
        Auth::require($u,'payments.manage');
        $action=choice($d,'action',['receive','cancel']);
        $reason=$action==='cancel'?field($d,'reason',500):'';
        return DB::transaction(function()use($u,$id,$action,$reason,$d){
            $stub=DB::one('SELECT reservation_id FROM cash_requests WHERE id=?',[$id]);
            if(!$stub)throw new HttpError('Payment slip not found.',404);
            // Always lock the booking first, matching manual payments and reservation edits.
            $r=DB::one('SELECT * FROM reservations WHERE id=? FOR UPDATE',[$stub['reservation_id']]);
            $slip=DB::one('SELECT * FROM cash_requests WHERE id=? FOR UPDATE',[$id]);
            if($slip['state']==='paid'&&$action==='receive'){
                $p=DB::one('SELECT voided_at FROM payments WHERE id=?',[$slip['payment_id']]);
                if($p['voided_at'])throw new HttpError('This receipt was voided. Generate a new slip if cash is still due.',409);
                return ['id'=>$id,'payment_id'=>$slip['payment_id']]; // Safe retry: never record cash twice.
            }
            if($slip['state']!=='pending')throw new HttpError('This slip is no longer pending. Refresh to see its current status.',409);
            if($action==='cancel'){
                self::closePending((int)$r['id'],$reason);
                return ['id'=>$id];
            }
            if($slip['guest_id']!=$r['guest_id']||money_cents($slip['amount'])>self::balance($r))throw new HttpError('The booking or balance has changed. Cancel this slip and generate a new one.',409);
            if(money_cents($d['expected_amount']??'')!==money_cents($slip['amount'])||($d['expected_method']??'')!==$slip['payment_method']||($d['expected_reference']??'')!==$slip['transaction_reference'])throw new HttpError('The guest changed this payment. Refresh and verify the current details before recording it.',409);
            if($slip['payment_method']!=='cash'&&$slip['transaction_reference']===''&&!DB::one('SELECT slip_id FROM cash_request_proofs WHERE slip_id=?',[$id]))throw new HttpError('Submit the transaction reference or upload the payment receipt before confirming this e-payment.',422);
            DB::run('INSERT INTO payments(reservation_id,amount,method,reference,notes,recorded_by) VALUES(?,?,?,?,?,?)',[$r['id'],$slip['amount'],$slip['payment_method'],$slip['transaction_reference']?:$slip['reference'],$slip['notes'],$u['id']]);
            $pid=DB::id();
            DB::run("UPDATE cash_requests SET state='paid',payment_id=? WHERE id=?",[$pid,$id]);
            audit('create','payments',$pid,'Payment received against '.$slip['reference']);
            audit('payment_received','cash_requests',$id,'Payment #'.$pid);
            $g=DB::one('SELECT user_id FROM guests WHERE id=?',[$slip['guest_id']]);
            if($g['user_id'])notify_user((int)$g['user_id'],'Payment received: PHP '.$slip['amount'].' for '.$r['reference'].'. Receipt '.$slip['reference'].' is ready in Payment.');
            self::ensureConfirmed($r,(int)$u['id']);
            return ['id'=>$id,'payment_id'=>$pid];
        });
    }

    // Caller holds the booking lock and transaction. Old slips must never remain payable.
    public static function closePending(int $rid,string $reason): void {
        DB::run("UPDATE cash_requests SET state='cancelled',cancelled_reason=?,cancelled_at=NOW() WHERE reservation_id=? AND state='pending'",[$reason,$rid]);
    }
}
