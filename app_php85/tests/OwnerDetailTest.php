<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\Owner\OwnerDetail;
use App\Domain\OwnerType;
use PHPUnit\Framework\TestCase;

final class OwnerDetailTest extends TestCase
{
    public function testFromRowAndDisplayName(): void
    {
        $detail = OwnerDetail::fromRow([
            'id' => 5,
            'type' => 'F',
            'title' => 'Ing.',
            'first_name' => 'Jan',
            'last_name' => 'Novák',
            'birth_date' => '1980-01-01',
            'ico' => '',
            'street' => '',
            'zip' => '',
            'city' => '',
            'phone' => '',
            'email' => '',
            'duedate' => null,
            'do_not_contact' => '0',
            'note' => '',
            'created_at' => '2024-01-01 12:00:00',
        ]);

        $this->assertSame(OwnerType::Person, $detail->type);
        $this->assertStringContainsString('Novák', $detail->displayName());
    }
}