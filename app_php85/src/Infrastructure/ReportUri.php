<?php

declare(strict_types=1);

namespace App\Infrastructure;

final class ReportUri
{
    /**
     * @param array<string, scalar> $query
     */
    public static function withQuery(string $baseUrl, array $query): string
    {
        $uri = \Uri\Rfc3986\Uri::parse($baseUrl);
        $existing = $uri->getQuery() ?? '';
        parse_str($existing, $params);
        foreach ($query as $key => $value) {
            $params[$key] = $value;
        }
        $uri = $uri->withQuery(http_build_query($params));

        return $uri->toString();
    }
}