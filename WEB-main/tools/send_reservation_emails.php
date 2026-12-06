<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
$lock=fopen(__DIR__.'/../storage/reservation-email-worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit;
do {
 try{ReservationEmails::process();}catch(Throwable $e){error_log('Reservation mail worker: '.$e->getMessage());}
 if(!in_array('--watch',$argv,true))break;
 sleep(10);
}while(true);
