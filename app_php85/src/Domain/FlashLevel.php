<?php

declare(strict_types=1);

namespace App\Domain;

enum FlashLevel: string
{
    case Ok = 'ok';
    case Error = 'error';

    public function cssClass(): string
    {
        return $this->value;
    }
}