<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config\AppSettings;
use App\Http\Request;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use PHPUnit\Framework\TestCase;

final class DataTableOrderByTest extends TestCase
{
    public function testUnknownSortFallsBackToDefault(): void
    {
        $table = $this->tableWithSortQuery(['sort' => 'DROP TABLE owners']);
        $table->setSortBy('name', 'asc');
        $table->addCol('Název', 30, 'name', 'string', true, 'name');

        $order = $table->buildOrderClause();

        $this->assertSame(' ORDER BY name asc', $order);
    }

    public function testAllowedSortUsesOrderByExpression(): void
    {
        $table = $this->tableWithSortQuery(['sort' => 'created', 'dir' => 'desc']);
        $table->addCol('Založeno', 12, 'created', 'datetime', true, 'o.created_at');

        $order = $table->buildOrderClause();

        $this->assertSame(' ORDER BY o.created_at desc', $order);
    }

    public function testNonSortableColumnIsIgnored(): void
    {
        $table = $this->tableWithSortQuery(['sort' => 'owner_html']);
        $table->setSortBy('o.id', 'asc');
        $table->addCol('Vlastník', 26, 'owner_html', 'html', false, '');

        $order = $table->buildOrderClause();

        $this->assertSame(' ORDER BY o.id asc', $order);
    }

    /** @param array<string, string> $query */
    private function tableWithSortQuery(array $query): DataTable
    {
        $settings = AppSettings::load(dirname(__DIR__));
        $db = new PdoDatabase($settings);
        $baseQuery = array_merge(['url' => 'owners'], $query);
        $request = new Request(
            query: $baseQuery,
            post: [],
            method: 'GET',
            requestUri: '/index.php?' . http_build_query($baseQuery),
            remoteAddr: '127.0.0.1',
            queryString: http_build_query($baseQuery),
        );

        return new DataTable($db, $request, AppSettings::LIST_LIMIT, 'owners');
    }
}