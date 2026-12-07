<?php

declare(strict_types=1);

namespace App\Http;

final class MatchResult
{
    public const STATUS_FOUND = 'found';
    public const STATUS_NOT_FOUND = 'not_found';
    public const STATUS_METHOD_NOT_ALLOWED = 'method_not_allowed';

    /**
     * @param callable(Request, mixed...): Response|null $handler
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @param list<string> $allowedMethods
     */
    public function __construct(
        public readonly string $status,
        public readonly mixed $handler = null,
        public readonly array $params = [],
        public readonly array $options = [],
        public readonly array $allowedMethods = [],
    ) {
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public static function found(callable $handler, array $params, array $options): self
    {
        return new self(self::STATUS_FOUND, $handler, $params, $options);
    }

    public static function notFound(): self
    {
        return new self(self::STATUS_NOT_FOUND);
    }

    /** @param list<string> $allowedMethods */
    public static function methodNotAllowed(array $allowedMethods): self
    {
        return new self(self::STATUS_METHOD_NOT_ALLOWED, allowedMethods: $allowedMethods);
    }
}