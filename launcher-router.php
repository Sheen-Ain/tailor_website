<?php

// Routing file for PHP's built-in server: real files are served directly, everything else goes to Laravel
$public = __DIR__ . DIRECTORY_SEPARATOR . 'public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if ($uri !== '/') {
    $file = realpath($public . $uri);

    if ($file !== false && str_starts_with($file, realpath($public) . DIRECTORY_SEPARATOR) && is_file($file)) {
        return false;
    }
}

require_once $public . '/index.php';