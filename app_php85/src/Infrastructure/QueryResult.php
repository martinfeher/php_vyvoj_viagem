<?php

declare(strict_types=1);

namespace App\Infrastructure;

use PDOStatement;

final class QueryResult
{
    public function __construct(
        private readonly PDOStatement $stmt,
        public readonly int $numRows,
    ) {
    }

    /** @return array<string, mixed>|false */
    public function fetchAssoc(): array|false
    {
        return $this->stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function fetchAll(): array
    {
        return $this->stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}