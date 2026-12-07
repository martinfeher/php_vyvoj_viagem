<?php

declare(strict_types=1);

namespace App\Tests;

use App\Listing\WhereBuilder;
use PHPUnit\Framework\TestCase;

final class WhereBuilderTest extends TestCase
{
    public function testEmptyBuild(): void
    {
        $built = (new WhereBuilder())->build();
        $this->assertSame('', $built['sql']);
        $this->assertSame([], $built['params']);
    }

    public function testEquals(): void
    {
        $builder = new WhereBuilder();
        $builder->addEquals('o.type', 'F', 'type');

        $built = $builder->build();
        $this->assertSame(' WHERE o.type = :type_1', $built['sql']);
        $this->assertSame(['type_1' => 'F'], $built['params']);
    }

    public function testLikeContains(): void
    {
        $builder = new WhereBuilder();
        $builder->addLikeContains('m.name', 'Lhota', 'mun');

        $built = $builder->build();
        $this->assertStringContainsString('m.name LIKE :mun_1', $built['sql']);
        $this->assertSame(['mun_1' => '%Lhota%'], $built['params']);
    }

    public function testOrLikeContains(): void
    {
        $builder = new WhereBuilder();
        $builder->addOrLikeContains(['o.last_name', 'o.first_name'], 'Novák');

        $built = $builder->build();
        $this->assertStringContainsString('o.last_name LIKE :search_1', $built['sql']);
        $this->assertStringContainsString('o.first_name LIKE :search_2', $built['sql']);
        $this->assertSame('%Novák%', $built['params']['search_1']);
        $this->assertSame('%Novák%', $built['params']['search_2']);
    }
}