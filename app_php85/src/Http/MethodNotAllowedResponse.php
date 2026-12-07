<?php

declare(strict_types=1);

namespace App\Http;

final class MethodNotAllowedResponse implements Response
{
    /** @param list<string> $allowedMethods */
    public function __construct(
        private readonly array $allowedMethods,
    ) {
    }

    public function send(): void
    {
        http_response_code(405);
        $methods = $this->allowedMethods;
        sort($methods);
        header('Allow: ' . implode(', ', $methods));
        echo '<h1>405 Method Not Allowed</h1>';
    }
}