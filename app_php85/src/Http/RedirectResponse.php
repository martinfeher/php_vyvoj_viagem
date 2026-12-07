<?php

declare(strict_types=1);

namespace App\Http;

final class RedirectResponse implements Response
{
    public function __construct(
        private readonly string $url,
    ) {
    }

    public function send(): void
    {
        header('Location: ' . $this->url);
    }
}