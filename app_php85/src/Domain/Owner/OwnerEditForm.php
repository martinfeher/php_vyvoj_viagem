<?php

declare(strict_types=1);

namespace App\Domain\Owner;

use App\Domain\OwnerType;

final readonly class OwnerEditForm
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        public int $id,
        public OwnerType $type,
        public string $title,
        public string $firstName,
        public string $lastName,
        public string $ico,
        public string $street,
        public string $zip,
        public string $city,
        public string $phone,
        public string $email,
        public string $duedate,
        public bool $doNotContact,
        public string $note,
        public array $errors,
    ) {
    }

    /** @param array<string, mixed> $row */
    /**
     * @param array<string, mixed> $row
     * @param list<string> $errors
     */
    public static function fromRow(array $row, int $id, array $errors = []): self
    {
        $duedate = (string) ($row['duedate'] ?? '');
        if ($duedate === '0000-00-00') {
            $duedate = '';
        }

        return new self(
            id: $id,
            type: OwnerType::fromString((string) ($row['type'] ?? 'F')),
            title: (string) ($row['title'] ?? ''),
            firstName: (string) ($row['first_name'] ?? ''),
            lastName: (string) ($row['last_name'] ?? ''),
            ico: (string) ($row['ico'] ?? ''),
            street: (string) ($row['street'] ?? ''),
            zip: (string) ($row['zip'] ?? ''),
            city: (string) ($row['city'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            duedate: $duedate,
            doNotContact: ($row['do_not_contact'] ?? '') === '1',
            note: (string) ($row['note'] ?? ''),
            errors: $errors,
        );
    }
}