<?php

declare(strict_types=1);

namespace App\Repository;

use App\Infrastructure\PdoDatabase;

final class MunicipalityRepository
{
    public function __construct(
        private readonly PdoDatabase $db,
    ) {
    }

    /** @return array<int, int> */
    public function parcelCountsForMunicipalities(array $municipalityIds): array
    {
        if ($municipalityIds === []) {
            return [];
        }

        $ids = implode(',', array_map('intval', $municipalityIds));
        $rows = $this->db->queryResult(
            'SELECT municipality_id, COUNT(*) AS cnt FROM parcels WHERE municipality_id IN (' . $ids . ') GROUP BY municipality_id'
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['municipality_id']] = (int) $r['cnt'];
        }

        return $map;
    }

    /** @return list<array<string, mixed>> */
    public function autocomplete(string $q): array
    {
        if (strlen($q) < 2) {
            return [];
        }

        $bind = $this->db->bindParam('q', $q . '%');
        $res = $this->db->query(
            'SELECT id, code, name, district FROM municipalities WHERE name LIKE :' . $bind . ' ORDER BY name LIMIT 15'
        );
        if ($res === false) {
            return [];
        }

        return $res->fetchAll();
    }

    /** @return array<string, string> */
    public function distinctDistricts(): array
    {
        $out = [];
        $res = $this->db->query('SELECT DISTINCT district FROM municipalities ORDER BY district');
        if ($res === false) {
            return $out;
        }
        while ($r = $res->fetchAssoc()) {
            $out[$r['district']] = $r['district'];
        }

        return $out;
    }

    /** @return array<string, string> */
    public function distinctRegions(): array
    {
        $out = [];
        $res = $this->db->query('SELECT DISTINCT region FROM municipalities ORDER BY region');
        if ($res === false) {
            return $out;
        }
        while ($r = $res->fetchAssoc()) {
            $out[$r['region']] = $r['region'];
        }

        return $out;
    }

    public function getName(int $id): ?string
    {
        $r = $this->db->queryOneResult('SELECT name FROM municipalities WHERE id = ' . (int) $id);
        return $r['name'] ?? null;
    }
}