<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Request;

final class Http
{
    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed>|null $baseQuery
     */
    public static function url(array $params = [], ?array $baseQuery = null, bool $keepCurrent = false): string
    {
        $query = $keepCurrent && $baseQuery !== null ? $baseQuery : [];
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

        return 'index.php?' . http_build_query($query);
    }

    /**
     * @param array<string, mixed|null> $params
     */
    public static function urlFor(Request $request, array $params = [], bool $keepCurrent = false): string
    {
        return self::url($params, $request->queryAll(), $keepCurrent);
    }
}