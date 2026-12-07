<?php

declare(strict_types=1);

namespace App\Support;

final class Str
{
    public static function h(mixed $s): string
    {
        return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
    }

    public static function mbUcFirst(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($s, 1, null, 'UTF-8');
    }

    public static function mbLcFirst(string $s): string
    {
        return mb_strtolower(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($s, 1, null, 'UTF-8');
    }

    public static function trimText(string $s, int $length = 80): string
    {
        if (strlen($s) <= $length) {
            return $s;
        }

        return mb_substr($s, 0, $length, 'UTF-8') . '…';
    }

    public static function normalizeSearch(string $value): string
    {
        $trimmed = $value |> trim(...);
        $collapsed = preg_replace('/\s+/u', ' ', $trimmed);

        return $collapsed ?? $trimmed;
    }

    public static function regexMatch(string $pattern, string $subject, int $group = 0): string|false
    {
        if (!preg_match($pattern, $subject, $m)) {
            return false;
        }

        return $m[$group] ?? false;
    }
}