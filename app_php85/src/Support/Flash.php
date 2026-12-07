<?php

declare(strict_types=1);

namespace App\Support;

final class Flash
{
    public static function set(string $msg, string $type = 'ok'): void
    {
        $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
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