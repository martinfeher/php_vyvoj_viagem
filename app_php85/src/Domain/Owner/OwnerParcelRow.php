<?php

declare(strict_types=1);

namespace App\Domain\Owner;

final readonly class OwnerParcelRow
{
    public function __construct(
        public int $ownershipId,
        public int $shareNum,
        public int $shareDen,
        public string $lvNumber,
        public int $parcelId,
        public string $cadastralArea,
        public string $cadastralCode,
        public string $parcelNumber,
        public int $areaM2,
        public string $landType,
        public string $municipalityName,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            ownershipId: (int) $row['ownership_id'],
            shareNum: (int) $row['share_num'],
            shareDen: (int) $row['share_den'],
            lvNumber: (string) ($row['lv_number'] ?? ''),
            parcelId: (int) $row['id'],
            cadastralArea: (string) ($row['cadastral_area'] ?? ''),
            cadastralCode: (string) ($row['cadastral_code'] ?? ''),
            parcelNumber: (string) ($row['parcel_number'] ?? ''),
            areaM2: (int) $row['area_m2'],
            landType: (string) ($row['land_type'] ?? ''),
            municipalityName: (string) ($row['municipality_name'] ?? ''),
        );
    }
}