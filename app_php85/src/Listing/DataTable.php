<?php

declare(strict_types=1);

namespace App\Listing;

use App\Config;
use App\Infrastructure\PdoDatabase;
use App\Support\Format;
use App\Support\Http;
use App\Support\Str;

final class DataTable
{
    public string $name = '';
    public string $table = '';
    public string $tableId = 'id';
    public string $itemName = 'záznamů';
    public int $limit;
    public string $detailUrl = '';
    public string $exportUrl = '';
    public string $searchValue = '';
    public string $sort = '';
    public string $sortDir = 'asc';
    public string $defaultSort = '';
    public string $defaultSortDir = 'asc';
    public int $page;
    public int $total = 0;
    public int $pages = 0;

    /** @var array<string, array<string, mixed>> */
    public array $cols = [];

    /** @var array<string, array<string, mixed>> */
    public array $filters = [];

    /** @var list<string> */
    public array $searchItems = [];

    /** @var list<string> */
    public array $sqlWhere = [];

    /** @var list<string> */
    public array $sqlJoin = [];

    /** @var list<string> */
    public array $selectItems = [];

    /** @var callable|null */
    private $rowFunction = null;

    /** @var callable(array<string, mixed>, self): array<string, mixed>|null */
    private $batchEnricher = null;

    public function __construct(
        private readonly PdoDatabase $db,
        ?string $name = null,
    ) {
        $this->name = $name ?? '';
        $this->limit = Config::LIST_LIMIT;
        $this->page = max(1, (int) Http::getParam('page', 1));
    }

    public function setItemName(string $name): void
    {
        $this->itemName = $name;
    }

    public function setTable(string $table): void
    {
        $this->table = $table;
    }

    public function setTableId(string $id): void
    {
        $this->tableId = $id;
    }

    public function setLimit(int $limit): void
    {
        $this->limit = $limit;
    }

    public function setDetailUrl(string $url): void
    {
        $this->detailUrl = $url;
    }

    public function setExportUrl(string $url): void
    {
        $this->exportUrl = $url;
    }

    public function addSelect(string $item): void
    {
        $this->selectItems[] = $item;
    }

    public function addJoin(string $sql): void
    {
        $this->sqlJoin[] = $sql;
    }

    public function addSQLWhereString(string $sql): void
    {
        $this->sqlWhere[] = $sql;
    }

    /** @param callable(array<string, mixed>, self): array<string, mixed> $fn */
    public function setRowShowFunction(callable $fn): void
    {
        $this->rowFunction = $fn;
    }

    /**
     * @param callable(list<array<string, mixed>>, self): list<array<string, mixed>> $fn
     */
    public function setBatchEnricher(callable $fn): void
    {
        $this->batchEnricher = $fn;
    }

    public function addCol(
        string $title,
        int $width = 0,
        string $sort = '',
        string $type = 'string',
        bool $sortable = true,
    ): void {
        $this->cols[$sort] = [
            'title' => $title,
            'width' => $width,
            'sort' => $sort,
            'type' => $type,
            'sortable' => $sortable,
        ];
    }

    /**
     * @param array<string, string> $options
     */
    public function addFilter(
        string $id,
        string $title,
        string $type = 'text',
        string $sql = '',
        array $options = [],
    ): void {
        $this->filters[$id] = [
            'id' => $id,
            'title' => $title,
            'type' => $type,
            'sql' => $sql,
            'options' => $options,
            'value' => trim((string) Http::getParam('f_' . $id, '')),
        ];
    }

    public function getFilterValue(string $id): string
    {
        return $this->filters[$id]['value'] ?? '';
    }

    public function hasFilter(string $id): bool
    {
        return strlen($this->getFilterValue($id)) > 0;
    }

    /** @param list<string> $items */
    public function setSearch(array $items, string $value): void
    {
        $this->searchItems = $items;
        $this->searchValue = trim($value);
    }

    public function setSortBy(string $sort, string $dir = 'asc'): void
    {
        $this->defaultSort = $sort;
        $this->defaultSortDir = $dir;
    }

    /** @return list<string> */
    public function getWhereArray(): array
    {
        $where = $this->sqlWhere;

        foreach ($this->filters as $f) {
            if ($f['value'] === '' || $f['sql'] === '') {
                continue;
            }
            $where[] = str_replace('{value}', $this->db->escapeForLegacyFilter((string) $f['value']), (string) $f['sql']);
        }

        if ($this->searchValue !== '' && $this->searchItems !== []) {
            $escaped = $this->db->escapeForLegacyFilter($this->searchValue);
            $parts = [];
            foreach ($this->searchItems as $item) {
                $parts[] = $item . " LIKE '%" . $escaped . "%'";
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }

        return $where;
    }

    private function getWhere(): string
    {
        return $this->db->getWhere($this->getWhereArray());
    }

    private function getJoin(): string
    {
        return implode("\n", $this->sqlJoin);
    }

    private function getSelect(): string
    {
        return $this->selectItems === [] ? '*' : implode(', ', $this->selectItems);
    }

    private function getOrder(): string
    {
        $sort = (string) Http::getParam('sort', '');
        $dir = strtolower((string) Http::getParam('dir', '')) === 'desc' ? 'desc' : 'asc';

        if ($sort !== '' && isset($this->cols[$sort]) && $this->cols[$sort]['sortable']) {
            $this->sort = $sort;
            $this->sortDir = $dir;
            return ' ORDER BY ' . $sort . ' ' . $dir;
        }

        if ($this->defaultSort !== '') {
            return ' ORDER BY ' . $this->defaultSort . ' ' . $this->defaultSortDir;
        }

        return '';
    }

    public function getCount(): int
    {
        $sql = 'SELECT COUNT(*) AS pocet FROM ' . $this->table . ' ' . $this->getJoin() . ' ' . $this->getWhere();
        $r = $this->db->queryOneResult($sql);
        return $r !== null ? (int) $r['pocet'] : 0;
    }

    /** @return list<array<string, mixed>>|false */
    public function getRows(bool $usePaging = true): array|false
    {
        $sql = 'SELECT ' . $this->getSelect() . '
            FROM ' . $this->table . '
            ' . $this->getJoin() . '
            ' . $this->getWhere() . '
            ' . $this->getOrder();

        if ($usePaging) {
            $sql .= ' LIMIT ' . (($this->page - 1) * $this->limit) . ', ' . $this->limit;
        } elseif ($this->limit > 0) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        $res = $this->db->query($sql);
        if ($res === false) {
            return false;
        }

        $rows = [];
        while ($r = $res->fetchAssoc()) {
            $rows[] = $r;
        }

        if ($this->batchEnricher !== null) {
            $rows = ($this->batchEnricher)($rows, $this);
        }

        if ($this->rowFunction !== null) {
            foreach ($rows as $i => $r) {
                $rows[$i] = ($this->rowFunction)($r, $this);
            }
        }

        return $rows;
    }

    public function show(): void
    {
        $this->total = $this->getCount();
        $this->pages = (int) ceil($this->total / $this->limit);

        $rows = $this->getRows();

        echo $this->showFilters();
        echo $this->showInfo();

        if ($rows === false || $rows === []) {
            echo '<p class="empty">Nebyly nalezeny žádné ' . $this->itemName . '.</p>';
            return;
        }

        echo $this->showTable($rows);
        echo $this->showPagination();
    }

    private function showFilters(): string
    {
        $html = '<form method="get" action="index.php" class="filters">';
        $html .= '<input type="hidden" name="url" value="' . Str::h(Http::getParam('url')) . '">';

        foreach ($this->filters as $f) {
            $html .= '<label>' . Str::h($f['title']) . ' ';
            if ($f['type'] === 'select') {
                $html .= '<select name="f_' . Str::h($f['id']) . '"><option value="">– vše –</option>'
                    . self::selectOptions($f['options'], $f['value']) . '</select>';
            } else {
                $attr = $f['type'] === 'autocomplete' ? ' data-autocomplete="' . Str::h($f['id']) . '" autocomplete="off"' : '';
                $html .= '<input type="text" name="f_' . Str::h($f['id']) . '" value="' . Str::h($f['value']) . '"' . $attr . '>';
            }
            $html .= '</label> ';
        }

        if ($this->searchItems !== []) {
            $html .= '<label>Hledat <input type="text" name="search" value="' . Str::h($this->searchValue)
                . '" placeholder="jméno, příjmení nebo IČO"></label> ';
        }

        $html .= '<button type="submit">Filtrovat</button> ';
        $html .= '<a href="' . Http::url(['url' => Http::getParam('url')]) . '" class="reset">zrušit filtr</a>';

        if ($this->exportUrl !== '') {
            $html .= ' <a href="' . $this->getExportLink() . '" class="button export">Export do CSV</a>';
        }

        $html .= '</form>';

        return $html;
    }

    /** @param array<string, string> $options */
    private static function selectOptions(array $options, ?string $selected = null): string
    {
        $html = '';
        foreach ($options as $key => $title) {
            $html .= '<option value="' . Str::h((string) $key) . '"'
                . ((string) $key === (string) $selected ? ' selected' : '') . '>' . Str::h($title) . '</option>';
        }

        return $html;
    }

    private function getExportLink(): string
    {
        $params = $_GET;
        unset($params['url'], $params['page'], $params['sort'], $params['dir']);
        if ($params === []) {
            return $this->exportUrl;
        }

        return $this->exportUrl . '&amp;' . Str::h(http_build_query($params));
    }

    private function showInfo(): string
    {
        $html = '<div class="section_info">Nalezeno <b>' . number_format($this->total, 0, ',', ' ') . '</b> ' . $this->itemName;
        if ($this->searchValue !== '') {
            $html .= ' pro hledaný výraz „<b>' . Str::h($this->searchValue) . '</b>“';
        }
        if ($this->pages > 1) {
            $html .= ', strana ' . $this->page . ' z ' . number_format($this->pages, 0, ',', ' ');
        }
        $html .= '</div>';

        return $html;
    }

    /** @param list<array<string, mixed>> $rows */
    private function showTable(array $rows): string
    {
        $html = '<table class="list"><thead><tr>';

        foreach ($this->cols as $key => $col) {
            $style = $col['width'] ? ' style="width: ' . (int) $col['width'] . '%"' : '';
            if ($col['sortable']) {
                $dir = ($this->sort === $key && $this->sortDir === 'asc') ? 'desc' : 'asc';
                $arrow = $this->sort === $key ? ($this->sortDir === 'asc' ? ' ▲' : ' ▼') : '';
                $html .= '<th' . $style . '><a href="' . Http::url(['sort' => $key, 'dir' => $dir, 'page' => null], true)
                    . '">' . Str::h($col['title']) . $arrow . '</a></th>';
            } else {
                $html .= '<th' . $style . '>' . Str::h($col['title']) . '</th>';
            }
        }

        $html .= '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $html .= '<tr' . (isset($r['_class']) ? ' class="' . Str::h($r['_class']) . '"' : '') . '>';
            foreach ($this->cols as $key => $col) {
                $html .= '<td class="col_' . Str::h($col['type']) . '">' . $this->formatCell($key, $col, $r) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    /** @param array<string, mixed> $col */
    private function formatCell(string $key, array $col, array $r): string
    {
        $field = $key;
        if (str_contains($field, '.')) {
            $parts = explode('.', $field);
            $field = end($parts);
        }

        $val = $r[$field] ?? null;

        return match ($col['type']) {
            'html' => (string) $val,
            'date' => Format::date(is_string($val) ? $val : null),
            'datetime' => Format::datetime(is_string($val) ? $val : null),
            'int' => number_format((int) $val, 0, ',', ' '),
            'area' => Format::area((float) $val),
            'link' => '<a href="' . $this->detailUrl . $r[$this->tableId] . '">' . Str::h($val) . '</a>',
            default => Str::h($val),
        };
    }

    private function showPagination(): string
    {
        if ($this->pages <= 1) {
            return '';
        }

        $html = '<div class="pagination">';

        if ($this->page > 1) {
            $html .= '<a href="' . Http::url(['page' => $this->page - 1], true) . '">‹ předchozí</a> ';
        }

        $from = max(1, $this->page - 4);
        $to = min($this->pages, $this->page + 4);

        if ($from > 1) {
            $html .= '<a href="' . Http::url(['page' => 1], true) . '">1</a> … ';
        }

        for ($i = $from; $i <= $to; $i++) {
            if ($i === $this->page) {
                $html .= '<b>' . $i . '</b> ';
            } else {
                $html .= '<a href="' . Http::url(['page' => $i], true) . '">' . $i . '</a> ';
            }
        }

        if ($to < $this->pages) {
            $html .= '… <a href="' . Http::url(['page' => $this->pages], true) . '">' . $this->pages . '</a> ';
        }

        if ($this->page < $this->pages) {
            $html .= '<a href="' . Http::url(['page' => $this->page + 1], true) . '">další ›</a>';
        }

        $html .= '</div>';

        return $html;
    }
}