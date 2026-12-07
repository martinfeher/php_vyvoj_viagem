<?php

declare(strict_types=1);

namespace App\Listing;

use App\Http\Request;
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
    public string $formAction = '';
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
    public array $sqlJoin = [];

    /** @var list<string> */
    public array $selectItems = [];

    /** @var list<array{column: string, value: string|int}> */
    private array $extraEquals = [];

    /** @var callable|null */
    private $rowFunction = null;

    /** @var callable(list<array<string, mixed>>, self): list<array<string, mixed>>|null */
    private $batchEnricher = null;

    public function __construct(
        private readonly PdoDatabase $db,
        private readonly Request $request,
        int $listLimit,
        ?string $name = null,
    ) {
        $this->name = $name ?? '';
        $this->limit = $listLimit;
        $this->page = max(1, (int) $request->query('page', 1));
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

    public function setFormAction(string $path): void
    {
        $this->formAction = $path;
    }

    public function addSelect(string $item): void
    {
        $this->selectItems[] = $item;
    }

    public function addJoin(string $sql): void
    {
        $this->sqlJoin[] = $sql;
    }

    public function addWhereEquals(string $column, string|int $value): void
    {
        $this->extraEquals[] = ['column' => $column, 'value' => $value];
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
        ?string $orderBy = null,
    ): void {
        $this->cols[$sort] = [
            'title' => $title,
            'width' => $width,
            'sort' => $sort,
            'type' => $type,
            'sortable' => $sortable,
            'orderBy' => $orderBy ?? $sort,
        ];
    }

    /**
     * @param array<int|string, string> $options
     */
    public function addFilter(
        string $id,
        string $title,
        string $inputType,
        string $column,
        FilterMatch $match,
        array $options = [],
    ): void {
        $this->filters[$id] = [
            'id' => $id,
            'title' => $title,
            'type' => $inputType,
            'column' => $column,
            'match' => $match,
            'options' => $options,
            'value' => trim((string) $this->request->query('f_' . $id, '')),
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
        $this->searchValue = Str::normalizeSearch($value);
    }

    public function setSortBy(string $sort, string $dir = 'asc'): void
    {
        $this->defaultSort = $sort;
        $this->defaultSortDir = $dir;
    }

    /**
     * @return array{sql: string, params: array<string, mixed>}
     */
    public function buildWhereClause(): array
    {
        $builder = new WhereBuilder();

        foreach ($this->filters as $f) {
            if ($f['value'] === '') {
                continue;
            }

            $match = $f['match'];
            $column = (string) $f['column'];
            $value = (string) $f['value'];

            if ($match === FilterMatch::Equals) {
                $builder->addEquals($column, $value, 'f_' . $f['id']);
            } else {
                $builder->addLikeContains($column, $value, 'f_' . $f['id']);
            }
        }

        if ($this->searchValue !== '' && $this->searchItems !== []) {
            $builder->addOrLikeContains($this->searchItems, $this->searchValue);
        }

        foreach ($this->extraEquals as $i => $extra) {
            $builder->addEquals($extra['column'], $extra['value'], 'extra_' . $i);
        }

        return $builder->build();
    }

    public function buildOrderClause(): string
    {
        return $this->getOrder();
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
        $sort = (string) $this->request->query('sort', '');
        $dir = strtolower((string) $this->request->query('dir', '')) === 'desc' ? 'desc' : 'asc';

        if ($sort !== '' && isset($this->cols[$sort]) && $this->cols[$sort]['sortable']) {
            $orderBy = (string) ($this->cols[$sort]['orderBy'] ?? '');
            if ($orderBy === '') {
                return $this->defaultSort !== ''
                    ? ' ORDER BY ' . $this->defaultSort . ' ' . $this->defaultSortDir
                    : '';
            }

            $this->sort = $sort;
            $this->sortDir = $dir;

            return ' ORDER BY ' . $orderBy . ' ' . $dir;
        }

        if ($this->defaultSort !== '') {
            return ' ORDER BY ' . $this->defaultSort . ' ' . $this->defaultSortDir;
        }

        return '';
    }

    public function getCount(): int
    {
        $where = $this->buildWhereClause();
        $sql = 'SELECT COUNT(*) AS pocet FROM ' . $this->table . ' ' . $this->getJoin() . ' ' . $where['sql'];
        $r = $this->db->fetchOne($sql, $where['params']);

        return $r !== null ? (int) $r['pocet'] : 0;
    }

    /** @return list<array<string, mixed>>|false */
    public function getRows(bool $usePaging = true): array|false
    {
        $where = $this->buildWhereClause();
        $sql = 'SELECT ' . $this->getSelect() . '
            FROM ' . $this->table . '
            ' . $this->getJoin() . '
            ' . $where['sql'] . '
            ' . $this->getOrder();

        if ($usePaging) {
            $sql .= ' LIMIT ' . (($this->page - 1) * $this->limit) . ', ' . $this->limit;
        } elseif ($this->limit > 0) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        $res = $this->db->execute($sql, $where['params']);
        if ($res === false) {
            return false;
        }

        $rows = $res->fetchAll();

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

    public function render(): string
    {
        $this->total = $this->getCount();
        $this->pages = (int) ceil($this->total / $this->limit);

        $rows = $this->getRows();

        $html = $this->showFilters();
        $html .= $this->showInfo();

        if ($rows === false || $rows === []) {
            $html .= '<p class="empty">Nebyly nalezeny žádné ' . $this->itemName . '.</p>';

            return $html;
        }

        $html .= $this->showTable($rows);
        $html .= $this->showPagination();

        return $html;
    }

    private function showFilters(): string
    {
        $action = $this->formAction !== '' ? $this->formAction : $this->request->path();
        $html = '<form method="get" action="' . Str::h($action) . '" class="filters">';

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
        $html .= '<a href="' . Str::h(Http::urlFor($this->request, [])) . '" class="reset">zrušit filtr</a>';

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
        $params = Http::listQueryParams($this->request->queryAll());
        unset($params['page'], $params['sort'], $params['dir']);
        if ($params === []) {
            return $this->exportUrl;
        }

        $separator = str_contains($this->exportUrl, '?') ? '&' : '?';

        return Str::h($this->exportUrl . $separator . http_build_query($params));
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
                $html .= '<th' . $style . '><a href="' . Str::h(Http::urlFor($this->request, ['sort' => $key, 'dir' => $dir, 'page' => null], true))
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

    /**
     * @param array<string, mixed> $col
     * @param array<string, mixed> $r
     */
    private function formatCell(string $key, array $col, array $r): string
    {
        $field = $key;
        if (str_contains($field, '.')) {
            $parts = explode('.', $field);
            $field = end($parts);
        }

        $val = $r[$field] ?? null;

        return match ($col['type']) {
            // Caller-built HTML: escape user data with Str::h() before assigning to the row.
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
            $html .= '<a href="' . Str::h(Http::urlFor($this->request, ['page' => $this->page - 1], true)) . '">‹ předchozí</a> ';
        }

        $from = max(1, $this->page - 4);
        $to = min($this->pages, $this->page + 4);

        if ($from > 1) {
            $html .= '<a href="' . Str::h(Http::urlFor($this->request, ['page' => 1], true)) . '">1</a> … ';
        }

        for ($i = $from; $i <= $to; $i++) {
            if ($i === $this->page) {
                $html .= '<b>' . $i . '</b> ';
            } else {
                $html .= '<a href="' . Str::h(Http::urlFor($this->request, ['page' => $i], true)) . '">' . $i . '</a> ';
            }
        }

        if ($to < $this->pages) {
            $html .= '… <a href="' . Str::h(Http::urlFor($this->request, ['page' => $this->pages], true)) . '">' . $this->pages . '</a> ';
        }

        if ($this->page < $this->pages) {
            $html .= '<a href="' . Str::h(Http::urlFor($this->request, ['page' => $this->page + 1], true)) . '">další ›</a>';
        }

        $html .= '</div>';

        return $html;
    }
}