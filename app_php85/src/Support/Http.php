<?php

declare(strict_types=1);

namespace App\Support;

final class Http
{
    public static function getParam(string $name, mixed $default = null): mixed
    {
        return $_GET[$name] ?? $default;
    }

    public static function postParam(string $name, mixed $default = null): mixed
    {
        return $_POST[$name] ?? $default;
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public static function url(array $params = [], bool $keepCurrent = false): string
    {
        $query = $keepCurrent ? $_GET : [];
        foreach ($params as $key => $val) {
            if ($val === null) {
                unset($query[$key]);
            } else {
                $query[$key] = $val;
            }
        }

        if ($query === []) {
            return 'index.php';
        }

        return 'index.php?' . Str::h(http_build_query($query));
    }

    public static function regexMatch(string $pattern, string $subject, int $group = 0): string|false
    {
        if (!preg_match($pattern, $subject, $m)) {
            return false;
        }

        return $m[$group] ?? false;
    }
}