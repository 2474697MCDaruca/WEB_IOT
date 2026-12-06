<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/013_cancellation_settlements.sql'));
echo "Guest cancellation settlement and refund records are ready. Existing bookings and payments were retained.\n";
