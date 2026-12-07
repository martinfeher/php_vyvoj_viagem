<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Request;

final class LegacyUrl
{
    /**
     * Převod index.php?url=… na novou cestu. Vrací null, pokud parametr url chybí.
     */
    public static function toPath(Request $request): ?string
    {
        $url = trim((string) $request->query('url', ''));
        if ($url === '') {
            return null;
        }

        $parts = explode('/', trim($url, '/'));
        $module = $parts[0] ?? 'dashboard';
        $action = $parts[1] ?? '';
        $id = (int) $request->query('id', 0);

        $path = match (true) {
            $module === 'ajax' && $action === 'municipalities' => '/ajax/municipalities',
            $module === 'dashboard' || ($module === '' && $action === '') => '/',
            $module === 'owners' && $action === 'export' => '/owners/export',
            $module === 'owners' && $action === 'detail' && $id > 0 => '/owners/' . $id,
            $module === 'owners' && $action === 'edit' && $id > 0 => '/owners/' . $id . '/edit',
            $module === 'owners' && $action === '' => '/owners',
            $module === 'parcels' && $action === '' => '/parcels',
            $module === 'municipalities' && $action === '' => '/municipalities',
            default => null,
        };

        if ($path === null) {
            return null;
        }

        $query = $request->queryAll();
        unset($query['url'], $query['id']);
        if ($query === []) {
            return $path;
        }

        return $path . '?' . http_build_query($query);
    }
}