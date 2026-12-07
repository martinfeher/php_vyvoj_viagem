<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config\AppSettings;
use App\Http\Request;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use App\Listing\FilterMatch;
use PHPUnit\Framework\TestCase;

final class DataTableWhereTest extends TestCase
{
    public function testFilterAndSearchUseBoundParameters(): void
    {
        $settings = AppSettings::load(dirname(__DIR__));
        $db = new PdoDatabase($settings);
        $request = new Request(
            query: [
                'url' => 'owners',
                'f_type' => 'F',
                'search' => 'Novák',
            ],
            post: [],
            method: 'GET',
            requestUri: '/index.php?url=owners',
            remoteAddr: '127.0.0.1',
            queryString: 'url=owners&f_type=F&search=Novák',
        );

        $table = new DataTable($db, $request, AppSettings::LIST_LIMIT, 'owners');
        $table->addFilter('type', 'Typ', 'select', 'o.type', FilterMatch::Equals);
        $table->setSearch(['o.last_name', 'o.first_name'], 'Novák');
        $table->addWhereEquals('o.ico', '12345678');

        $where = $table->buildWhereClause();

        $this->assertStringContainsString('o.type = :', $where['sql']);
        $this->assertStringContainsString('o.ico = :', $where['sql']);
        $this->assertStringContainsString('LIKE :', $where['sql']);
        $this->assertStringNotContainsString("'Novák'", $where['sql']);
        $this->assertStringNotContainsString("'12345678'", $where['sql']);
        $this->assertContains('F', $where['params']);
        $this->assertContains('12345678', $where['params']);
    }
}