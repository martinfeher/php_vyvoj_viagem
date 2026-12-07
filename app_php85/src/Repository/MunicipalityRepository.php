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

    /**
     * @param list<int> $municipalityIds
     * @return array<int, int>
     */
    public function parcelCountsForMunicipalities(array $municipalityIds): array
    {
        if ($municipalityIds === []) {
            return [];
        }

        $in = PdoDatabase::whereIn('municipality_id', $municipalityIds, 'mid');
        $rows = $this->db->fetchAll(
            'SELECT municipality_id, COUNT(*) AS cnt FROM parcels WHERE ' . $in['sql'] . ' GROUP BY municipality_id',
            $in['params'],
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['municipality_id']] = (int) $r['cnt'];
        }

        return $map;
    }

    /** @return list<array{id: int, code: string, name: string, district: string}> */
    public function autocomplete(string $q): array
    {
        if (strlen($q) < 2) {
            return [];
        }

        $rows = $this->db->fetchAll(
            'SELECT id, code, name, district FROM municipalities WHERE name LIKE :q ORDER BY name LIMIT 15',
            ['q' => $q . '%'],
        );

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int) $r['id'],
                'code' => (string) $r['code'],
                'name' => (string) $r['name'],
                'district' => (string) $r['district'],
            ];
        }

        return $out;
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
        $r = $this->db->fetchOne('SELECT name FROM municipalities WHERE id = :id', ['id' => $id]);

        return $r['name'] ?? null;
    }
}