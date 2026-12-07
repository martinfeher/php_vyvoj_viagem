<?php

declare(strict_types=1);

namespace App\Listing;

final class WhereBuilder
{
    /** @var list<string> */
    private array $parts = [];

    /** @var array<string, mixed> */
    private array $params = [];

    private int $paramIndex = 0;

    public function addEquals(string $column, string|int $value, string $prefix = 'eq'): void
    {
        $param = $this->nextParam($prefix);
        $this->parts[] = $column . ' = :' . $param;
        $this->params[$param] = $value;
    }

    public function addLikeContains(string $column, string $value, string $prefix = 'like'): void
    {
        $param = $this->nextParam($prefix);
        $this->parts[] = $column . ' LIKE :' . $param;
        $this->params[$param] = '%' . $value . '%';
    }

    /** @param list<string> $columns */
    public function addOrLikeContains(array $columns, string $value, string $prefix = 'search'): void
    {
        if ($columns === []) {
            return;
        }

        $orParts = [];
        foreach ($columns as $column) {
            $param = $this->nextParam($prefix);
            $orParts[] = $column . ' LIKE :' . $param;
            $this->params[$param] = '%' . $value . '%';
        }

        $this->parts[] = '(' . implode(' OR ', $orParts) . ')';
    }

    /**
     * @return array{sql: string, params: array<string, mixed>}
     */
    public function build(): array
    {
        if ($this->parts === []) {
            return ['sql' => '', 'params' => []];
        }

        return [
            'sql' => ' WHERE ' . implode(' AND ', $this->parts),
            'params' => $this->params,
        ];
    }

    private function nextParam(string $prefix): string
    {
        $this->paramIndex++;

        return $prefix . '_' . $this->paramIndex;
    }
}