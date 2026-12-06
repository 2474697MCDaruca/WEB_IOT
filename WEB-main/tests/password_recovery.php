<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
if (!str_starts_with($config['db_name'],'resort360_test')) { fwrite(STDERR,"An isolated resort360_test database is required; the test was not run.\n"); exit(1); }

$suffix=strtoupper(bin2hex(random_bytes(5)));
$ip='198.51.100.'.random_int(1,254);
$_SERVER['REMOTE_ADDR']=$ip;
$users=[];
$assert=static function(bool $condition,string $message): void { if(!$condition)throw new RuntimeException($message); };
$createUser=static function(string $case)use($suffix,&$users): array {
    $email="reset-$case-$suffix@example.test";
    DB::run('INSERT INTO users(role_id,name,email,password_hash) VALUES(4,?,?,?)',["Reset Test $case",$email,password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
    $id=(int)DB::id();
    $users[]=['id'=>$id,'email'=>$email];
    return ['id'=>$id,'email'=>$email];
};
$expectRejected=static function(array $user,string $code,string $password,string $message)use($assert): void {
    try {
        Auth::resetWithEmailCode(['email'=>$user['email'],'code'=>$code,'password'=>$password]);
    } catch(HttpError $error) {
        $assert($error->status===422,$message.' should be rejected as an invalid/expired code.');
        return;
    }
    throw new RuntimeException($message.' was unexpectedly accepted.');
};
try {
    foreach(['invalid','expired','used','valid'] as $case) {
        $user=$createUser($case);
        $code='58310427';
        $hash=password_hash($code,PASSWORD_DEFAULT);
        if($case==='expired')DB::run('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_SUB(NOW(),INTERVAL 1 MINUTE))',[$user['id'],$hash]);
        elseif($case==='used')DB::run('INSERT INTO password_resets(user_id,token_hash,expires_at,used_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE),NOW())',[$user['id'],$hash]);
        else DB::run('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))',[$user['id'],$hash]);

        $original=DB::one('SELECT password_hash,session_version FROM users WHERE id=?',[$user['id']]);
        if($case!=='valid') {
            $expectRejected($user,$case==='invalid'?'12345678':$code,'ChangedPass123',$case);
            $unchanged=DB::one('SELECT password_hash,session_version FROM users WHERE id=?',[$user['id']]);
            $assert($unchanged['password_hash']===$original['password_hash']&&$unchanged['session_version']===$original['session_version'],"$case code attempt must not change the account.");
            continue;
        }

        Auth::resetWithEmailCode(['email'=>$user['email'],'code'=>$code,'password'=>'ChangedPass123']);
        $updated=DB::one('SELECT password_hash,session_version FROM users WHERE id=?',[$user['id']]);
        $reset=DB::one('SELECT token_hash,used_at FROM password_resets WHERE user_id=?',[$user['id']]);
        $assert(password_verify('ChangedPass123',$updated['password_hash']),'A valid code must save the new password.');
        $assert((int)$updated['session_version']===(int)$original['session_version']+1,'A password reset must invalidate existing sessions.');
        $assert($reset['used_at']!==null&&password_verify($code,$reset['token_hash']),'A successful reset must consume the stored hash.');
        $expectRejected($user,$code,'ChangedAgain123','reused');
    }
    echo "Password recovery code checks passed.\n";
} finally {
    $emailBuckets=[];
    foreach($users as $user) {
        $emailBuckets[]=hash('sha256','password-reset:verify:email:'.$user['email']);
        DB::run('DELETE FROM password_resets WHERE user_id=?',[$user['id']]);
        DB::run('DELETE FROM users WHERE id=?',[$user['id']]);
    }
    $emailBuckets[]=hash('sha256','password-reset:verify:ip:'.$ip);
    if($emailBuckets)DB::run('DELETE FROM auth_attempts WHERE bucket IN ('.implode(',',array_fill(0,count($emailBuckets),'?')).')',$emailBuckets);
}
