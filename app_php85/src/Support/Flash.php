<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\FlashLevel;

final class Flash
{
    public static function set(string $msg, FlashLevel $type = FlashLevel::Ok): void
    {
        $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type->cssClass()];
    }

    public static function show(): string
    {
        if (empty($_SESSION['flash'])) {
            return '';
        }

        $html = '';
        foreach ($_SESSION['flash'] as $f) {
            $html .= '<div class="flash flash_' . Str::h($f['type']) . '">' . Str::h($f['msg']) . '</div>';
        }
        unset($_SESSION['flash']);

        return $html;
    }
}