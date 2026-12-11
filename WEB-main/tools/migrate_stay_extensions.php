<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
DB::connection()->exec(file_get_contents(__DIR__.'/../database/migrations/020_stay_extensions.sql'));
echo "Stay extension requests and history ready.\n";
