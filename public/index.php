<?php
declare(strict_types=1);

// Server bawaan PHP: biarkan berkas statis dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php') && !str_contains($path, '/.')) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/routes.php';
