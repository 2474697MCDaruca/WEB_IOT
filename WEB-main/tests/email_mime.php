<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../app/Mailer.php';
foreach(["\n","\r\n",''] as $separator){
    $body='<p>Basic feedback</p>'.$separator.'<!--RESORT360_AMP_PART-->'.$separator.'<html amp4email><body>{{message}}</body></html>'.$separator.'<!--RESORT360_PLAIN_ALT-->'.$separator.'Plain feedback';
    $mail=Mailer::prepareMessageBody($body,true);
    if($mail->Body!=='<p>Basic feedback</p>'||$mail->AltBody!=='Plain feedback'||!($mail instanceof ResortAmpMailer))throw new RuntimeException('Email alternatives were not separated.');
    $mail->setFrom('sender@example.com');
    $mail->addAddress('guest@example.com');
    $mail->Subject='Feedback packaging test';
    $mail->preSend();
    $mime=$mail->getSentMIMEMessage();
    $plain=strpos($mime,'Content-Type: text/plain');
    $amp=strpos($mime,'Content-Type: text/x-amp-html');
    $html=strpos($mime,'Content-Type: text/html');
    if($plain===false||$amp===false||$html===false||!($plain<$amp&&$amp<$html))throw new RuntimeException('Incorrect MIME alternative order.');
    if(str_contains(substr($mime,$html),'{{message}}'))throw new RuntimeException('AMP template leaked into HTML.');
    echo 'PASS: separate plain, AMP and HTML alternatives (separator length '.strlen($separator).')'.PHP_EOL;
}
