<?php

declare(strict_types=1);

namespace App\Module\Municipalities;

use App\Config\AppSettings;
use App\Http\HtmlResponse;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use App\Listing\FilterMatch;
use App\Repository\MunicipalityRepository;

final class MunicipalitiesController
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly MunicipalityRepository $municipalities,
    ) {
    }

    public function handle(Request $request, string $action): Response
    {
        if ($action !== '') {
            return new HtmlResponse('Obce', '<h1>Stránka nenalezena</h1>');
        }

        $districts = $this->municipalities->distinctDistricts();
        $regions = $this->municipalities->distinctRegions();

        $section = new DataTable($this->db, $request, AppSettings::LIST_LIMIT, 'municipalities');
        $section->setItemName('obcí');
        $section->setTable('municipalities');
        $section->setTableId('id');

        $section->addCol('Kód', 8, 'code');
        $section->addCol('Název', 30, 'name');
        $section->addCol('Okres', 20, 'district');
        $section->addCol('Kraj', 18, 'region');
        $section->addCol('Parcel', 8, 'parcels', 'int', false);
        $section->addCol('', 8, 'owners_link', 'html', false);

        $section->addFilter('district', 'Okres', 'select', 'district', FilterMatch::Equals, $districts);
        $section->addFilter('region', 'Kraj', 'select', 'region', FilterMatch::Equals, $regions);
        $section->setSearch(['name', 'code'], (string) $request->query('search', ''));
        $section->setSortBy('name', 'asc');

        $repo = $this->municipalities;
        $section->setBatchEnricher(function (array $rows) use ($repo): array {
            $ids = array_map(fn (array $r) => (int) $r['id'], $rows);
            $counts = $repo->parcelCountsForMunicipalities($ids);

            foreach ($rows as $i => $r) {
                $rows[$i]['parcels'] = $counts[(int) $r['id']] ?? 0;
            }

            return $rows;
        });

        $section->setRowShowFunction(function (array $r): array {
            $r['owners_link'] = '<a href="index.php?url=owners&amp;f_municipality='
                . urlencode((string) $r['name']) . '">vlastníci</a>';

            return $r;
        });

        $content = '<h1>Obce</h1>' . $section->render();

        return new HtmlResponse('Obce', $content);
    }
}