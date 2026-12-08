<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/013_cancellation_settlements.sql'));
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/014_guest_cancellation_refund_half_paid.sql'));
echo "Guest cancellation settlements are ready. Existing guest cancellations with payments are available for refund review.\n";
