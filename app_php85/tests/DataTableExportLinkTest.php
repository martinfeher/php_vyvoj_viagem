<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config\AppSettings;
use App\Http\Request;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class DataTableExportLinkTest extends TestCase
{
    public function testExportLinkUsesQuestionMarkForPathOnlyExportUrl(): void
    {
        $settings = AppSettings::load(dirname(__DIR__));
        $db = new PdoDatabase($settings);
        $request = new Request(
            query: [
                'f_type' => 'F',
                'search' => 'Novák',
            ],
            post: [],
            method: 'GET',
            requestUri: '/owners?f_type=F&search=Novák',
            remoteAddr: '127.0.0.1',
            queryString: 'f_type=F&search=Novák',
            path: '/owners',
        );

        $table = new DataTable($db, $request, $settings::LIST_LIMIT, 'owners');
        $table->setExportUrl('/owners/export');

        $method = new ReflectionMethod(DataTable::class, 'getExportLink');
        $method->setAccessible(true);
        $link = (string) $method->invoke($table);

        self::assertStringStartsWith('/owners/export?', $link);
        self::assertStringContainsString('f_type=F', $link);
        self::assertStringContainsString('search=', $link);
    }
}