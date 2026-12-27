<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

if (PHP_VERSION_ID < 80200) {
    http_response_code(503);
    exit('Select PHP 8.2 or newer in your hosting panel.');
}
foreach (['storage/app/private', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache', 'bootstrap/cache'] as $directory) {
    if (! is_writable(__DIR__.'/../'.$directory)) {
        http_response_code(503);
        exit('Application storage is unavailable. Check the hosting permission checklist.');
    }
}
define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
