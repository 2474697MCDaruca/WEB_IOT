<?php
declare(strict_types=1);
$config = [
    'db_host' => getenv('RESORT_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('RESORT_DB_PORT') ?: '3306',
    'db_name' => getenv('RESORT_DB_NAME') ?: 'resort360',
    'db_user' => getenv('RESORT_DB_USER') ?: 'root',
    'db_pass' => getenv('RESORT_DB_PASS') ?: '',
    'smtp_host' => getenv('RESORT_SMTP_HOST') ?: '',
    'smtp_port' => (int)(getenv('RESORT_SMTP_PORT') ?: 587),
    'smtp_username' => getenv('RESORT_SMTP_USERNAME') ?: '',
    'smtp_password' => getenv('RESORT_SMTP_PASSWORD') ?: '',
    'smtp_encryption' => getenv('RESORT_SMTP_ENCRYPTION') ?: 'tls',
    'smtp_from' => getenv('RESORT_SMTP_FROM') ?: '',
    'smtp_from_name' => getenv('RESORT_SMTP_FROM_NAME') ?: 'Resort360',
    'app_url' => rtrim(getenv('RESORT_APP_URL') ?: 'http://localhost:8080', '/'),
    'timezone' => 'Asia/Manila', 'session_timeout' => 1800,
];
if (is_file(__DIR__.'/local.php')) $config = array_replace($config, require __DIR__.'/local.php');
return $config;
