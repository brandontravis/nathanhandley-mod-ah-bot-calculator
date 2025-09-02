<?php
// Router for PHP built-in server

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = __DIR__ . $uri;

// Serve existing static files directly
if ($uri !== '/' && is_file($path)) {
    return false; // let built-in server handle it
}

// API routing
if (strpos($uri, '/api/') === 0) {
    require __DIR__ . '/api/index.php';
    return true;
}

// Default to index.html
require __DIR__ . '/index.html';
return true;






