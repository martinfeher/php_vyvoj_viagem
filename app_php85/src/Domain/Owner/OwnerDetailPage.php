<?php

declare(strict_types=1);

namespace App\Domain\Owner;

final readonly class OwnerDetailPage
{
    /**
     * @param list<OwnerParcelRow> $parcels
     * @param list<OwnerNoteRow> $notes
     */
    public function __construct(
        public int $id,
        public OwnerDetail $owner,
        public string $ownerName,
        public array $parcels,
        public array $notes,
        public int $totalArea,
        public float $shareArea,
        public string $flash,
    ) {
    }
}