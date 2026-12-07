<?php

declare(strict_types=1);

namespace App\Module\Parcels;

use App\Config\AppSettings;
use App\Http\HtmlResponse;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use App\Listing\FilterMatch;
use App\Repository\ParcelRepository;
use App\Support\Format;
use App\Support\Str;

final class ParcelsController
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly ParcelRepository $parcels,
    ) {
    }

    public function handle(Request $request, string $action): Response
    {
        if ($action !== '') {
            return new HtmlResponse('Parcely', '<h1>Stránka nenalezena</h1>');
        }

        $landTypes = $this->parcels->distinctLandTypes();

        $section = new DataTable($this->db, $request, AppSettings::LIST_LIMIT, 'parcels');
        $section->setItemName('parcel');
        $section->setTable('parcels p');
        $section->setTableId('id');
        $section->addSelect('p.*');
        $section->addSelect('m.name AS municipality_name');
        $section->addJoin('LEFT JOIN municipalities m ON m.id = p.municipality_id');

        $section->addCol('Obec', 18, 'municipality_name', 'string', false);
        $section->addCol('Katastrální území', 20, 'p.cadastral_area', 'string', true, 'p.cadastral_area');
        $section->addCol('Parcela', 8, 'parcel', 'string', false);
        $section->addCol('LV', 6, 'lv', 'string', false);
        $section->addCol('Druh pozemku', 14, 'land_type', 'string', false);
        $section->addCol('Výměra', 9, 'p.area_m2', 'area', true, 'p.area_m2');
        $section->addCol('Vlastníci', 25, 'owners_html', 'html', false);

        $section->addFilter('municipality', 'Obec', 'autocomplete', 'm.name', FilterMatch::LikeContains);
        $section->addFilter('land_type', 'Druh', 'select', 'p.land_type', FilterMatch::Equals, $landTypes);
        $section->setSearch(['p.parcel_number', 'p.cadastral_code'], (string) $request->query('search', ''));
        $section->setSortBy('p.id', 'asc');

        $repo = $this->parcels;
        $section->setBatchEnricher(function (array $rows) use ($repo): array {
            $ids = array_map(fn (array $r) => (int) $r['id'], $rows);
            $ownersByParcel = $repo->ownersForParcels($ids);

            foreach ($rows as $i => $r) {
                $rows[$i]['_owners'] = $ownersByParcel[(int) $r['id']] ?? [];
            }

            return $rows;
        });

        $section->setRowShowFunction(function (array $r): array {
            $owners = $r['_owners'] ?? [];
            $links = [];
            $lv = [];
            foreach ($owners as $o) {
                $links[] = '<a href="index.php?url=owners/detail&amp;id=' . $o['id'] . '">'
                    . Str::h(Format::ownerName($o)) . '</a> <small>('
                    . Format::share((int) $o['share_num'], (int) $o['share_den']) . ')</small>';
                $lv[$o['lv_number']] = $o['lv_number'];
            }

            $r['owners_html'] = $links !== []
                ? implode('<br>', $links)
                : '<span class="muted">bez vlastníka</span>';
            $r['lv'] = implode(', ', $lv);
            $r['land_type'] = Str::mbUcFirst((string) $r['land_type']);
            $r['parcel'] = $r['parcel_number'];

            return $r;
        });

        $content = '<h1>Parcely</h1>' . $section->render();
        $content .= '<p class="hint">Hledat lze podle čísla parcely (např. „st. 121“ nebo „1517/9“) nebo kódu katastrálního území.</p>';

        return new HtmlResponse('Parcely', $content);
    }
}