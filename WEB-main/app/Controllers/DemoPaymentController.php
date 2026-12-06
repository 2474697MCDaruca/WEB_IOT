<?php
require dirname(__DIR__).'/bootstrap.php';
if(!DemoPayments::enabled()){http_response_code(404);exit;}
define('APP_VIEW', true);
require dirname(__DIR__, 2).'/views/demo-payment.php';
