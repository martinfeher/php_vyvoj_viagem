<?php

declare(strict_types=1);

use App\Config\AppSettings;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Europe/Prague');
setlocale(LC_ALL, 'cs_CZ.UTF-8', 'cs_CZ', 'czech');

return AppSettings::load(dirname(__DIR__));