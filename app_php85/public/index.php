<?php

declare(strict_types=1);

use App\Core\Container;
use App\Core\Kernel;
use App\Core\View;
use App\Support\AppLog;

/** @var \App\Config\AppSettings $settings */
$settings = require dirname(__DIR__) . '/src/bootstrap.php';

if ($settings->debug) {
    error_reporting(E_ALL);
} else {
    error_reporting(E_ERROR | E_PARSE);
}

ini_set('display_errors', '1');

View::configure($settings);
AppLog::configure($settings);

$kernel = new Kernel(new Container($settings), $settings);
$kernel->run();