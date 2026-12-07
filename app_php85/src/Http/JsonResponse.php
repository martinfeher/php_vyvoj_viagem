<?php

declare(strict_types=1);

namespace App\Http;

final class JsonResponse implements Response
{
    /**
     * @param array<string, mixed>|list<mixed> $data
     */
    public function __construct(
        private readonly array $data,
        private readonly int $status = 200,
    ) {
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->data, JSON_THROW_ON_ERROR);
    }
}