<?php

spl_autoload_register(function (string $className): void {
    // Only handle our App namespace
    $prefix = 'App\\';
    $baseDir = __DIR__ . DIRECTORY_SEPARATOR;
    $prefixLen = strlen($prefix);

    if (strncmp($prefix, $className, $prefixLen) !== 0) {
        return;
    }

    $relativeClass = substr($className, $prefixLen);
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});



