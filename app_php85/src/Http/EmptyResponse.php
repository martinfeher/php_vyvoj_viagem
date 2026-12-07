<?php

declare(strict_types=1);

namespace App\Http;

final class EmptyResponse implements Response
{
    public function __construct(
        private readonly int $status = 204,
    ) {
    }

    public function send(): void
    {
        http_response_code($this->status);
    }
}