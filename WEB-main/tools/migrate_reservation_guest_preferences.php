<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/017_reservation_guest_preferences.sql'));
echo "Reservation guest preferences ready.\n";
