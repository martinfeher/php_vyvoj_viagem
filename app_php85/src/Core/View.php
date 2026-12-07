<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\AppSettings;

final class View
{
    private static AppSettings $settings;

    public static function configure(AppSettings $settings): void
    {
        self::$settings = $settings;
    }

    public static function settings(): AppSettings
    {
        return self::$settings;
    }

    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include self::$settings->root() . '/templates/' . $template . '.php';

        return (string) ob_get_clean();
    }
}