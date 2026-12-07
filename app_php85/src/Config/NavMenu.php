<?php

declare(strict_types=1);

namespace App\Config;

final class NavMenu
{
    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            'dashboard' => 'Přehled',
            'owners' => 'Vlastníci',
            'parcels' => 'Parcely',
            'municipalities' => 'Obce',
        ];
    }

    /** @return array<string, string> */
    public static function paths(): array
    {
        return [
            'dashboard' => '/',
            'owners' => '/owners',
            'parcels' => '/parcels',
            'municipalities' => '/municipalities',
        ];
    }
}