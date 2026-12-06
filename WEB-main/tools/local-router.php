<?php
declare(strict_types=1);
// Local LAN entry point: PHP's development server does not enforce .htaccess.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$root = realpath(__DIR__.'/..');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/') $path = '/home.php';
$allowed = ['/home.php','/index.php','/login.php','/cash-slip.php','/api/index.php','/api/demo-payment.php','/api/sensor.php','/api/export.php'];
$file = realpath($root.$path);
$assetRoot = realpath($root.'/assets').DIRECTORY_SEPARATOR;
$isAsset = $file && str_starts_with($path, '/assets/')
    && str_starts_with($file, $assetRoot)
    && preg_match('/\.(css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot)$/i', $file)
    && !preg_match('~(?:^|[/\\\\])\.~', $path);
if (!$file || !is_file($file) || (!in_array($path, $allowed, true) && !$isAsset)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}
if ($isAsset) {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = ['css'=>'text/css','js'=>'application/javascript','png'=>'image/png',
        'jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif','svg'=>'image/svg+xml',
        'webp'=>'image/webp','ico'=>'image/x-icon','woff'=>'font/woff','woff2'=>'font/woff2',
        'ttf'=>'font/ttf','eot'=>'application/vnd.ms-fontobject'];
    if (in_array($extension, ['png','jpg','jpeg'], true)) {
        header('Vary: Accept');
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'image/webp') && is_file($file.'.webp')) {
            $file .= '.webp';
            $extension = 'webp';
        }
    }
    header('Content-Type: '.$types[$extension]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    $etag = '"'.sha1($file.':'.filemtime($file).':'.filesize($file)).'"';
    header('ETag: '.$etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        return true;
    }
    if (in_array($extension, ['css','js','svg'], true)) ob_start('ob_gzhandler');
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') readfile($file);
    return true;
}
ob_start('ob_gzhandler');
// This listener serves the trusted local network over HTTP.
// Local HTTP: do not mark session cookies Secure.
$_SERVER['SCRIPT_NAME'] = $path;
$_SERVER['SCRIPT_FILENAME'] = $file;
require $file;
return true;
