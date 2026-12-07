<?php

declare(strict_types=1);

namespace App\Domain\Owner;

final readonly class OwnerNoteRow
{
    public function __construct(
        public int $id,
        public string $note,
        public string $createdBy,
        public string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            note: (string) ($row['note'] ?? ''),
            createdBy: (string) ($row['created_by'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
        );
    }
}