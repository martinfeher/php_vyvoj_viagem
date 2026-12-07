<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     */
    public function __construct(
        private array $query,
        private array $post,
        private string $method,
        private string $requestUri,
        private string $remoteAddr,
        private string $queryString,
        private string $path,
    ) {
    }

    public static function fromGlobals(): self
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

        return new self(
            query: $_GET,
            post: $_POST,
            method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
            requestUri: $requestUri,
            remoteAddr: $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            queryString: $_SERVER['QUERY_STRING'] ?? '',
            path: Router::normalizePath($requestUri),
        );
    }

    public function query(string $name, mixed $default = null): mixed
    {
        return $this->query[$name] ?? $default;
    }

    public function post(string $name, mixed $default = null): mixed
    {
        return $this->post[$name] ?? $default;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function requestUri(): string
    {
        return $this->requestUri;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function remoteAddr(): string
    {
        return $this->remoteAddr;
    }

    public function queryString(): string
    {
        return $this->queryString;
    }

    /** @return array<string, mixed> */
    public function queryAll(): array
    {
        return $this->query;
    }

    public function sessionUser(string $default): string
    {
        return $_SESSION['user'] ?? $default;
    }

    public function setSessionUser(string $user): void
    {
        $_SESSION['user'] = $user;
    }
}