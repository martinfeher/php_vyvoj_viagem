<?php

declare(strict_types=1);

namespace App\Tests;

use App\Infrastructure\PdoDatabase;
use PHPUnit\Framework\TestCase;

final class PdoDatabaseWhereInTest extends TestCase
{
    public function testWhereInGeneratesPlaceholders(): void
    {
        $in = PdoDatabase::whereIn('owner_id', [10, 20], 'oid');

        $this->assertSame('owner_id IN (:oid_0, :oid_1)', $in['sql']);
        $this->assertSame(['oid_0' => 10, 'oid_1' => 20], $in['params']);
    }

    public function testWhereInEmpty(): void
    {
        $in = PdoDatabase::whereIn('owner_id', [], 'oid');
        $this->assertSame('0=1', $in['sql']);
    }
}