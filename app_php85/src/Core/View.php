<?php

declare(strict_types=1);

namespace App\Core;

use App\Config;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include Config::root() . '/templates/' . $template . '.php';
        return (string) ob_get_clean();
    }
}