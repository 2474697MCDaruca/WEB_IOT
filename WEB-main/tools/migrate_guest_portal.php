<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
try{
    $sql=file_get_contents(__DIR__.'/../database/migrations/014_guest_portal.sql');
    if($sql===false)throw new RuntimeException('Unable to read guest portal migration.');
    DB::connection()->exec($sql);
    echo "Guest portal tables are ready. Existing reservations and payments were retained.\n";
}catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\n");exit(1);}
