<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\OwnerType;

final class Format
{
    public static function date(?string $date, string $empty = '–'): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return $empty;
        }

        $ts = strtotime($date);
        return $ts !== false ? date('j. n. Y', $ts) : $empty;
    }

    public static function datetime(?string $date, string $empty = '–'): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00 00:00:00') {
            return $empty;
        }

        $ts = strtotime($date);
        return $ts !== false ? date('j. n. Y H:i', $ts) : $empty;
    }

    public static function area(int|float $m2): string
    {
        if ($m2 >= 10000) {
            return number_format($m2 / 10000, 2, ',', ' ') . ' ha';
        }

        return number_format((float) $m2, 0, ',', ' ') . ' m²';
    }

    public static function share(int $num, int $den): string
    {
        if ($num === $den) {
            return 'celý';
        }

        return $num . '/' . $den;
    }

    public static function ownerTypeLabel(OwnerType|string $type, bool $lower = false): string
    {
        $enum = $type instanceof OwnerType ? $type : OwnerType::tryFromString($type) ?? OwnerType::Person;

        $label = match ($enum) {
            OwnerType::Person => 'Fyzická osoba',
            OwnerType::Company => 'Právnická osoba',
        };

        return $lower ? Str::mbLcFirst($label) : $label;
    }

    /** @param array{type?: string, title?: string, first_name?: string, last_name?: string} $r */
    public static function ownerName(array $r): string
    {
        if (($r['type'] ?? '') === OwnerType::Company->value) {
            return (string) ($r['last_name'] ?? '');
        }

        return trim(($r['title'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    }
}