<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\AppSettings;
use App\Infrastructure\PdoDatabase;

final class AppLog
{
    private static AppSettings $settings;

    public static function configure(AppSettings $settings): void
    {
        self::$settings = $settings;
    }

    public static function write(string $file, string $msg): void
    {
        $line = date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL;
        @file_put_contents(self::$settings->logDir() . '/' . $file, $line, FILE_APPEND);
    }

    public static function access(string $page, string $user, string $ip, PdoDatabase $db): void
    {
        (void) $db->execute(
            'INSERT INTO access_log (page, ip, user_name, created_at) VALUES (:page, :ip, :user, NOW())',
            [
                'page' => substr($page, 0, 255),
                'ip' => $ip,
                'user' => $user,
            ],
        );
    }
}