<?php

declare(strict_types=1);

namespace App\Support;

use App\Config;

final class AppLog
{
    public static function write(string $file, string $msg): void
    {
        $line = date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL;
        @file_put_contents(Config::logDir() . '/' . $file, $line, FILE_APPEND);
    }

    public static function access(string $page, string $user, string $ip, \App\Infrastructure\PdoDatabase $db): void
    {
        $db->execute(
            'INSERT INTO access_log (page, ip, user_name, created_at) VALUES (:page, :ip, :user, NOW())',
            [
                'page' => substr($page, 0, 255),
                'ip' => $ip,
                'user' => $user,
            ]
        );
    }
}