<?php

declare(strict_types=1);

namespace App\Domain;

enum OwnerType: string
{
    case Person = 'F';
    case Company = 'P';

    public static function tryFromString(string $value): ?self
    {
        return self::tryFrom($value);
    }

    public static function fromString(string $value): self
    {
        return self::tryFrom($value) ?? self::Person;
    }
}