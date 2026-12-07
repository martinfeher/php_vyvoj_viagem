<?php

declare(strict_types=1);

namespace App\Http;

final class HtmlResponse implements Response
{
    public function __construct(
        public readonly string $title,
        public readonly string $content,
        public readonly bool $wrapInLayout = true,
    ) {
    }

    public function send(): void
    {
        echo $this->content;
    }
}