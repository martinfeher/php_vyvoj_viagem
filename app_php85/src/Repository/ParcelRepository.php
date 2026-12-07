<?php

declare(strict_types=1);

namespace App\Repository;

use App\Infrastructure\PdoDatabase;
use App\Support\Str;

final class ParcelRepository
{
    public function __construct(
        private readonly PdoDatabase $db,
    ) {
    }

    /**
     * @param list<int> $parcelIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function ownersForParcels(array $parcelIds): array
    {
        if ($parcelIds === []) {
            return [];
        }

        $in = PdoDatabase::whereIn('os.parcel_id', $parcelIds, 'pid');
        $rows = $this->db->fetchAll(
            'SELECT os.parcel_id, o.id, o.type, o.title, o.first_name, o.last_name,
                os.share_num, os.share_den, os.lv_number
            FROM ownerships os
            LEFT JOIN owners o ON o.id = os.owner_id
            WHERE ' . $in['sql'] . '
            ORDER BY os.parcel_id, o.last_name',
            $in['params'],
        );

        $grouped = [];
        foreach ($rows as $r) {
            $pid = (int) $r['parcel_id'];
            $grouped[$pid][] = $r;
        }

        return $grouped;
    }

    /** @return array<string, string> */
    public function distinctLandTypes(): array
    {
        $out = [];
        $res = $this->db->query('SELECT DISTINCT land_type FROM parcels ORDER BY land_type');
        if ($res === false) {
            return $out;
        }

        while ($r = $res->fetchAssoc()) {
            $out[$r['land_type']] = Str::mbUcFirst((string) $r['land_type']);
        }

        return $out;
    }
}