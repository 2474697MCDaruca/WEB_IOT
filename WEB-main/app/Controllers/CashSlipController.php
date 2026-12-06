<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
try {
    $u=Auth::user();$id=integer($_GET,'id');
    $rows=Resort::list($u,'cash_requests',['id'=>$id])['rows'];
    if(!$rows)throw new HttpError('Payment slip not found.',404);
    $r=$rows[0];$paid=$r['status']==='paid';
} catch(Throwable $error) {
    http_response_code($error instanceof HttpError?$error->status:500);
    echo e($error instanceof HttpError?$error->getMessage():'Unable to load payment slip.');exit;
}
require dirname(__DIR__, 2).'/views/payment-print.php';
