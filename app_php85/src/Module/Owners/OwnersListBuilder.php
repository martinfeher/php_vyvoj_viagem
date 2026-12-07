<?php

declare(strict_types=1);

namespace App\Module\Owners;

use App\Config\AppSettings;
use App\Http\Request;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use App\Listing\FilterMatch;
use App\Repository\OwnerRepository;
use App\Support\Format;
use App\Support\Http;
use App\Support\Str;

final class OwnersListBuilder
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly OwnerRepository $owners,
        private readonly Request $request,
        private readonly AppSettings $settings,
    ) {
    }

    public function build(?DataTable $section = null, bool $forExport = false): DataTable
    {
        if ($section === null) {
            $section = new DataTable($this->db, $this->request, $this->settings::LIST_LIMIT, 'owners');
        }

        $section->setItemName('vlastníků');
        $section->setTable('owners o');
        $section->setTableId('id');
        $section->setFormAction(Http::to('/owners'));
        $section->setDetailUrl('/owners/');
        $section->setExportUrl(Http::to('/owners/export'));
        $section->addSelect('o.*');

        $section->addFilter('municipality', 'Obec', 'autocomplete', 'm.name', FilterMatch::LikeContains);
        /** @var array<string, string> $typeOptions */
        $typeOptions = ['F' => 'Fyzická osoba', 'P' => 'Právnická osoba'];
        $dncOptions = [];
        $dncOptions['1'] = 'ano';
        $dncOptions['0'] = 'ne';
        $section->addFilter('type', 'Typ', 'select', 'o.type', FilterMatch::Equals, $typeOptions);
        $section->addFilter('dnc', 'Neoslovovat', 'select', 'o.do_not_contact', FilterMatch::Equals, $dncOptions);

        $section->addJoin('LEFT JOIN municipalities m ON m.id = o.municipality_id');
        $section->addSelect('m.name AS municipality_name');

        $search = (string) $this->request->query('search', '');
        $ico = Str::regexMatch('/^\s*(\d{8})\s*$/', $search, 1);
        if ($ico !== false) {
            $section->addWhereEquals('o.ico', $ico);
            $search = '';
        }
        $section->setSearch(['o.last_name', 'o.first_name'], $search);
        $section->setSortBy("CONCAT(o.last_name, ' ', o.first_name)", 'asc');

        if (!$forExport) {
            $section->setBatchEnricher(function (array $rows, DataTable $table): array {
                $ids = array_map(fn (array $r) => (int) $r['id'], $rows);
                $counts = $this->owners->parcelCountsForOwners($ids);
                $inMun = [];
                if ($table->hasFilter('municipality')) {
                    $inMun = $this->owners->parcelsInMunicipalityForOwners($ids, $table->getFilterValue('municipality'));
                }

                foreach ($rows as $i => $r) {
                    $id = (int) $r['id'];
                    $rows[$i]['parcel_count'] = $counts[$id] ?? 0;
                    $rows[$i]['_in_municipality'] = $inMun[$id] ?? null;
                }

                return $rows;
            });

            $section->setRowShowFunction([$this, 'formatRow']);
        }

        return $section;
    }

      /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    public function formatRow(array $r, DataTable $section): array
    {
        $html = '<a href="' . Str::h(Http::to('/owners/' . $r['id'])) . '">' . Str::h(Format::ownerName($r)) . '</a>';
        if (($r['do_not_contact'] ?? '') === '1') {
            $html .= ' <span class="badge badge_red">neoslovovat</span>';
        }
        if (strlen((string) ($r['note'] ?? ''))) {
            $html .= ' <span class="badge" title="' . Str::h($r['note']) . '">pozn.</span>';
        }
        $r['owner_html'] = $html;

        $r['type_label'] = Format::ownerTypeLabel((string) $r['type']);
        $r['birth_ico'] = $r['type'] === 'P' ? 'IČO ' . $r['ico'] : Format::date($r['birth_date'] ?? null);
        $r['municipality_html'] = Str::h($r['municipality_name'] ?? '');
        $r['parcel_count'] = $r['parcel_count'] ?? 0;

        if ($section->hasFilter('municipality')) {
            $in = $r['_in_municipality'] ?? null;
            if ($in !== null && $in['cnt'] > 0) {
                $r['in_municipality'] = $in['cnt'] . ' <small>(' . Format::area($in['area']) . ')</small>';
            } else {
                $r['in_municipality'] = '<span class="muted">–</span>';
            }
        }

        $duedate = $r['duedate'] ?? '';
        if ($duedate === '0000-00-00' || $duedate === '' || $duedate === 0) {
            $r['duedate_html'] = '<span class="muted">nenastaven</span>';
        } else {
            $ts = strtotime((string) $duedate);
            $r['duedate_html'] = '<span class="' . ($ts < time() ? 'overdue' : 'planned') . '">' . date('j. n. Y', $ts) . '</span>';
        }

        if (!(int) $r['parcel_count']) {
            $r['_class'] = 'no_parcels';
        }

        return $r;
    }
}