<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Owner\OwnerDetail;
use App\Domain\Owner\OwnerNoteRow;
use App\Domain\Owner\OwnerParcelRow;
use App\Infrastructure\PdoDatabase;

final class OwnerRepository
{
    public function __construct(
        private readonly PdoDatabase $db,
    ) {
    }

    /**
     * @param list<int> $ownerIds
     * @return array<int, int>
     */
    public function parcelCountsForOwners(array $ownerIds): array
    {
        if ($ownerIds === []) {
            return [];
        }

        $in = PdoDatabase::whereIn('owner_id', $ownerIds, 'oid');
        $rows = $this->db->fetchAll(
            'SELECT owner_id, COUNT(*) AS cnt FROM ownerships WHERE ' . $in['sql'] . ' GROUP BY owner_id',
            $in['params'],
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['owner_id']] = (int) $r['cnt'];
        }

        return $map;
    }

    /**
     * @param list<int> $ownerIds
     * @return array<int, array{cnt: int, area: float}>
     */
    public function parcelsInMunicipalityForOwners(array $ownerIds, string $municipalityPattern): array
    {
        if ($ownerIds === [] || $municipalityPattern === '') {
            return [];
        }

        $in = PdoDatabase::whereIn('os.owner_id', $ownerIds, 'oid');
        $params = $in['params'];
        $params['mun'] = '%' . $municipalityPattern . '%';

        $rows = $this->db->fetchAll(
            'SELECT os.owner_id,
                COUNT(*) AS cnt,
                SUM(p.area_m2 * os.share_num / os.share_den) AS area
            FROM ownerships os
            INNER JOIN parcels p ON p.id = os.parcel_id
            INNER JOIN municipalities m ON m.id = p.municipality_id
            WHERE ' . $in['sql'] . '
              AND m.name LIKE :mun
            GROUP BY os.owner_id',
            $params,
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

    /** @return list<OwnerParcelRow> */
    public function fetchParcelsForOwner(int $ownerId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT os.id AS ownership_id, os.share_num, os.share_den, os.lv_number,
                p.id, p.cadastral_area, p.cadastral_code, p.parcel_number, p.area_m2, p.land_type,
                m.name AS municipality_name
            FROM ownerships os
            LEFT JOIN parcels p ON p.id = os.parcel_id
            LEFT JOIN municipalities m ON m.id = p.municipality_id
            WHERE os.owner_id = :owner_id
            ORDER BY m.name, p.cadastral_area, p.parcel_number',
            ['owner_id' => $ownerId],
        );

        return array_map(OwnerParcelRow::fromRow(...), $rows);
    }

    public function fetchOwnerDetail(int $id): ?OwnerDetail
    {
        $row = $this->db->fetchOne(
            'SELECT o.*, m.name AS municipality_name, m.code AS municipality_code, m.district, m.region
            FROM owners o
            LEFT JOIN municipalities m ON m.id = o.municipality_id
            WHERE o.id = :id',
            ['id' => $id],
        );

        return $row !== null ? OwnerDetail::fromRow($row) : null;
    }

    /** @return list<OwnerNoteRow> */
    public function fetchNotes(int $ownerId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM owner_notes WHERE owner_id = :owner_id ORDER BY created_at DESC, id DESC',
            ['owner_id' => $ownerId],
        );

        return array_map(OwnerNoteRow::fromRow(...), $rows);
    }

    public function deleteNoteForOwner(int $noteId, int $ownerId): bool
    {
        $res = $this->db->execute(
            'DELETE FROM owner_notes WHERE id = :id AND owner_id = :owner_id LIMIT 1',
            ['id' => $noteId, 'owner_id' => $ownerId],
        );

        return $res !== false && $res->numRows > 0;
    }

    /** @param array<string, mixed> $data */
    public function addNote(array $data): int|false
    {
        return $this->db->insert($data, 'owner_notes');
    }
}