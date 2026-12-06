<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/015_cash_request_payment_proofs.sql'));
echo "Cash request payment proof storage ready.\n";
