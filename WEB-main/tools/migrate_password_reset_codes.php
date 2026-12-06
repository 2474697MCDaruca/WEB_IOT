<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
try {
    $column=DB::one("SHOW COLUMNS FROM password_resets LIKE 'token_hash'");
    if(!$column)throw new RuntimeException('The password_resets.token_hash column was not found.');
    if(strtolower($column['Type'])!=='varchar(255)') {
        $migration=file_get_contents(__DIR__.'/../database/migrations/007_email_reset_codes.sql');
        if($migration===false)throw new RuntimeException('Unable to read the email reset-code migration.');
        DB::connection()->exec($migration);
    }
    echo "Email verification-code storage is ready. Existing reset records were retained.\n";
} catch(Throwable $error) {
    fwrite(STDERR,$error->getMessage()."\n");
    exit(1);
}
