<?php

declare(strict_types=1);

namespace App\Http;

final class StreamResponse implements Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly array $headers,
        private readonly \Closure $writer,
    ) {
    }

    public function send(): void
    {
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        ($this->writer)();
    }
}