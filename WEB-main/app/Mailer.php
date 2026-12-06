<?php
declare(strict_types=1);
final class ResortAmpMailer extends \PHPMailer\PHPMailer\PHPMailer {
    public string $ampBody='';
    public function createBody() {
        $body=parent::createBody();
        if($this->ampBody===''||$this->message_type!=='alt')return $body;
        $marker=$this->textLine('--'.$this->boundary[1]).'Content-Type: text/html; charset=';
        $position=strpos($body,$marker);
        if($position===false)return $body;
        $part=$this->textLine('--'.$this->boundary[1]).$this->headerLine('Content-Type','text/x-amp-html; charset=UTF-8').$this->headerLine('Content-Transfer-Encoding','7bit').static::$LE.$this->ampBody.static::$LE;
        return substr($body,0,$position).$part.substr($body,$position);
    }
}
final class Mailer {
    public static function prepareMessageBody(string $body,bool $html=false,?string $ampBody=null): \PHPMailer\PHPMailer\PHPMailer {
        $plain='';
        if($html){
            // Match the markers themselves: queued email line endings can change.
            [$body,$plain]=array_pad(explode('<!--RESORT360_PLAIN_ALT-->',$body,2),2,'');
            if(str_contains($body,'<!--RESORT360_AMP_PART-->')){
                [$body,$embeddedAmp]=explode('<!--RESORT360_AMP_PART-->',$body,2);
                $ampBody??=trim($embeddedAmp);
            }
        }
        $mail=$html&&$ampBody!==null&&$ampBody!==''?new ResortAmpMailer(true):new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->CharSet='UTF-8';
        $mail->isHTML($html);
        $mail->Body=trim($body);
        $mail->AltBody=trim($plain);
        if($mail instanceof ResortAmpMailer){
            $mail->ampBody=$ampBody;
            if($mail->AltBody==='')$mail->AltBody=trim(strip_tags($body));
        }
        return $mail;
    }
    private static function config(): array {
        return require __DIR__.'/../config/config.php';
    }
    public static function assertConfigured(): void {
        $config=self::config();
        if(!class_exists(\PHPMailer\PHPMailer\PHPMailer::class))throw new HttpError('Email recovery is unavailable until Composer dependencies are installed.',503);
        if(trim($config['smtp_host'])===''||!filter_var($config['smtp_from'],FILTER_VALIDATE_EMAIL))throw new HttpError('Email recovery is not configured. Set the SMTP server and sender email.',503);
        if($config['smtp_port']<1||$config['smtp_port']>65535||!in_array($config['smtp_encryption'],['tls','ssl'],true))throw new HttpError('Email recovery SMTP settings are invalid.',503);
        if($config['smtp_username']===''&&$config['smtp_password']!=='')throw new HttpError('SMTP username is missing. Set smtp_username in config/local.php.',503);
        if($config['smtp_username']!==''&&$config['smtp_password']==='') {
            $passwordName=strtolower($config['smtp_host'])==='smtp.gmail.com'?'Google App Password':'SMTP password';
            throw new HttpError("$passwordName is missing. Set smtp_password in config/local.php.",503);
        }
        if(strtolower($config['smtp_host'])==='smtp.gmail.com'&&stripos($config['smtp_password'],'YOUR_GOOGLE_APP_PASSWORD')!==false) {
            throw new HttpError('Replace YOUR_GOOGLE_APP_PASSWORD in config/local.php with the actual 16-character Google App Password. Do not use your regular Gmail password.',503);
        }
    }
    public static function sendPasswordResetCode(array $user,string $code): void {
        self::sendMessage($user,'Your MNB Beach Resort password verification code',"Hello {$user['name']},\n\nYour password reset verification code is: {$code}\n\nIt expires in 30 minutes and can be used once. If you did not request this code, you can ignore this message.\n");
    }
    public static function sendMessage(array $user,string $subject,string $body,bool $html=false,?string $ampBody=null): void {
        self::assertConfigured();
        $config=self::config();
        $mail=self::prepareMessageBody($body,$html,$ampBody);
        try {
            $mail->isSMTP();
            $mail->Host=$config['smtp_host'];
            $mail->Port=$config['smtp_port'];
            $mail->SMTPAuth=$config['smtp_username']!=='';
            $mail->Username=$config['smtp_username'];
            $mail->Password=preg_replace('/\s+/', '', trim($config['smtp_password']));
            $mail->SMTPSecure=$config['smtp_encryption']==='ssl'
                ?\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                :\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout=15;
            $mail->CharSet='UTF-8';
            $mail->setFrom($config['smtp_from'],$config['smtp_from_name']);
            $mail->addAddress($user['email'],$user['name']);
            $mail->Subject=$subject;
            $mail->send();
        } catch(\PHPMailer\PHPMailer\Exception $error) {
            $detail=str_contains(strtolower($mail->ErrorInfo),'authenticat')
                ?'Gmail rejected the SMTP credentials. Use a 16-character Google App Password, not the account password.'
                :'SMTP delivery failed: '.$mail->ErrorInfo;
            throw new RuntimeException($detail,0,$error);
        }
    }
}
