<?php

declare(strict_types=1);

namespace App;

final class Config
{
    public const DEBUG = false;
    public const APP_NAME = 'Evidence vlastníků';
    public const APP_VERSION = '3.0.0-php85';
    public const APP_USER = 'operator.a';
    public const LIST_LIMIT = 50;
    public const EXPORT_LIMIT = 20000;
    public const REPORT_PING_URL = 'http://reporting.invalid/api/ping';
    public const REPORT_UPLOAD_URL = 'http://reporting.invalid/api/upload';

    public static function dbHost(): string
    {
        $host = getenv('DB_HOST');
        return $host !== false && $host !== '' ? $host : 'db';
    }

    public static function dbName(): string
    {
        return 'legacy_crm';
    }

    public static function dbUser(): string
    {
        return 'crm';
    }

    public static function dbPass(): string
    {
        return 'crm';
    }

    public static function root(): string
    {
        return dirname(__DIR__);
    }

    public static function logDir(): string
    {
        return self::root() . '/var/logs';
    }

    public static function reportDir(): string
    {
        return self::root() . '/var/reports';
    }

    public static function devConsoleEnabled(): bool
    {
        $env = getenv('APP_DEBUG');
        if ($env !== false) {
            return filter_var($env, FILTER_VALIDATE_BOOLEAN);
        }

        return self::DEBUG;
    }
}