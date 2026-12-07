<?php

declare(strict_types=1);

namespace App\Repository;

use App\Infrastructure\PdoDatabase;

final class OwnerRepository
{
    public function __construct(
        private readonly PdoDatabase $db,
    ) {
    }

    /** @return array<int, int> owner_id => count */
    public function parcelCountsForOwners(array $ownerIds): array
    {
        if ($ownerIds === []) {
            return [];
        }

        $ids = implode(',', array_map('intval', $ownerIds));
        $rows = $this->db->queryResult(
            'SELECT owner_id, COUNT(*) AS cnt FROM ownerships WHERE owner_id IN (' . $ids . ') GROUP BY owner_id'
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['owner_id']] = (int) $r['cnt'];
        }

        return $map;
    }

    /**
     * @return array<int, array{cnt: int, area: float}>
     */
    public function parcelsInMunicipalityForOwners(array $ownerIds, string $municipalityPattern): array
    {
        if ($ownerIds === [] || $municipalityPattern === '') {
            return [];
        }

        $ids = implode(',', array_map('intval', $ownerIds));
        $bind = $this->db->bindParam('mun', '%' . $municipalityPattern . '%');
        $rows = $this->db->queryResult(
            'SELECT os.owner_id,
                COUNT(*) AS cnt,
                SUM(p.area_m2 * os.share_num / os.share_den) AS area
            FROM ownerships os
            INNER JOIN parcels p ON p.id = os.parcel_id
            INNER JOIN municipalities m ON m.id = p.municipality_id
            WHERE os.owner_id IN (' . $ids . ')
              AND m.name LIKE :' . $bind . '
            GROUP BY os.owner_id'
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['owner_id']] = [
                'cnt' => (int) $r['cnt'],
                'area' => (float) $r['area'],
            ];
        }

        return $map;
    }

    /** @return list<array<string, mixed>> */
    public function fetchParcelsForOwner(int $ownerId): array
    {
        return $this->db->queryResult(
            'SELECT os.id AS ownership_id, os.share_num, os.share_den, os.lv_number,
                p.id, p.cadastral_area, p.cadastral_code, p.parcel_number, p.area_m2, p.land_type,
                m.name AS municipality_name
            FROM ownerships os
            LEFT JOIN parcels p ON p.id = os.parcel_id
            LEFT JOIN municipalities m ON m.id = p.municipality_id
            WHERE os.owner_id = ' . (int) $ownerId . '
            ORDER BY m.name, p.cadastral_area, p.parcel_number'
        );
    }

    public function fetchOwnerDetail(int $id): ?array
    {
        return $this->db->queryOneResult(
            'SELECT o.*, m.name AS municipality_name, m.code AS municipality_code, m.district, m.region
            FROM owners o
            LEFT JOIN municipalities m ON m.id = o.municipality_id
            WHERE o.id = ' . (int) $id
        );
    }

    /** @return list<array<string, mixed>> */
    public function fetchNotes(int $ownerId): array
    {
        return $this->db->queryResult(
            'SELECT * FROM owner_notes WHERE owner_id = ' . (int) $ownerId . ' ORDER BY created_at DESC, id DESC'
        );
    }

    public function deleteNote(int $noteId): void
    {
        $this->db->execute('DELETE FROM owner_notes WHERE id = :id LIMIT 1', ['id' => $noteId]);
    }

    /** @param array<string, mixed> $data */
    public function addNote(array $data): int|false
    {
        return $this->db->insert($data, 'owner_notes');
    }
}