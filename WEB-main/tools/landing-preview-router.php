<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
    || (!in_array($path, ['/', '/home.php', '/index.php'], true)
        && !str_starts_with($path, '/assets/'))) {
    http_response_code(404);
    exit;
}

// This public preview always renders the signed-out landing page.
if ($path === '/index.php') {
    $_SERVER['REQUEST_URI'] = '/home.php';
}
$_COOKIE = [];
require __DIR__.'/demo-router.php';
