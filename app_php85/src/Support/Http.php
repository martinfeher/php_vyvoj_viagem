<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Request;

final class Http
{
    /**
     * @param array<string, mixed> $query
     */
    public static function to(string $path, array $query = [], string $fragment = ''): string
    {
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            $path = '/';
        }

        $url = $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        if ($fragment !== '') {
            $url .= '#' . ltrim($fragment, '#');
        }

        return $url;
    }

    /**
     * @param array<string, mixed|null> $params
     */
    public static function urlFor(Request $request, array $params = [], bool $keepCurrent = false): string
    {
        $query = $keepCurrent ? self::listQueryParams($request->queryAll()) : [];
        foreach ($params as $key => $val) {
            if ($val === null) {
                unset($query[$key]);
            } else {
                $query[$key] = $val;
            }
        }

        return self::to($request->path(), $query);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public static function listQueryParams(array $query): array
    {
        unset($query['url'], $query['id']);

        return $query;
    }
}