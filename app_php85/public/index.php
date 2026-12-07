<?php

declare(strict_types=1);

use App\Config;
use App\Core\Container;
use App\Core\Kernel;

require dirname(__DIR__) . '/vendor/autoload.php';

if (Config::DEBUG) {
    error_reporting(E_ALL);
} else {
    error_reporting(E_ERROR | E_PARSE);
}

ini_set('display_errors', '1');
date_default_timezone_set('Europe/Prague');
setlocale(LC_ALL, 'cs_CZ.UTF-8', 'cs_CZ', 'czech');

$kernel = new Kernel(new Container());
$kernel->run();