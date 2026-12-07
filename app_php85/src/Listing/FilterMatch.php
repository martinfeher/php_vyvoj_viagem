<?php

declare(strict_types=1);

namespace App\Listing;

enum FilterMatch
{
    case Equals;
    case LikeContains;
}