<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/009_booking_communication.sql'));
echo "Booking email, payment plans, and reschedule tables ready.\n";
