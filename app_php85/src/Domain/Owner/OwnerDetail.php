<?php

declare(strict_types=1);

namespace App\Domain\Owner;

use App\Domain\OwnerType;
use App\Support\Format;

final readonly class OwnerDetail
{
    public function __construct(
        public int $id,
        public OwnerType $type,
        public string $title,
        public string $firstName,
        public string $lastName,
        public ?string $birthDate,
        public string $ico,
        public string $street,
        public string $zip,
        public string $city,
        public string $phone,
        public string $email,
        public ?string $duedate,
        public bool $doNotContact,
        public string $note,
        public string $createdAt,
        public ?string $municipalityName,
        public ?string $municipalityCode,
        public ?string $district,
        public ?string $region,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            type: OwnerType::fromString((string) ($row['type'] ?? 'F')),
            title: (string) ($row['title'] ?? ''),
            firstName: (string) ($row['first_name'] ?? ''),
            lastName: (string) ($row['last_name'] ?? ''),
            birthDate: isset($row['birth_date']) ? (string) $row['birth_date'] : null,
            ico: (string) ($row['ico'] ?? ''),
            street: (string) ($row['street'] ?? ''),
            zip: (string) ($row['zip'] ?? ''),
            city: (string) ($row['city'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            duedate: isset($row['duedate']) ? (string) $row['duedate'] : null,
            doNotContact: ($row['do_not_contact'] ?? '') === '1',
            note: (string) ($row['note'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            municipalityName: isset($row['municipality_name']) ? (string) $row['municipality_name'] : null,
            municipalityCode: isset($row['municipality_code']) ? (string) $row['municipality_code'] : null,
            district: isset($row['district']) ? (string) $row['district'] : null,
            region: isset($row['region']) ? (string) $row['region'] : null,
        );
    }

    public function displayName(): string
    {
        if ($this->type === OwnerType::Company) {
            return $this->lastName;
        }

        if ($this->firstName !== '') {
            return Format::ownerName([
                'type' => $this->type->value,
                'title' => $this->title,
                'first_name' => $this->firstName,
                'last_name' => $this->lastName,
            ]);
        }

        return $this->lastName;
    }
}