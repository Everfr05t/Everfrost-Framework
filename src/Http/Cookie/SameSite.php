<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http\Cookie;

enum SameSite: string
{
    case STRICT = 'Strict';
    case LAX = 'Lax';
    case NONE = 'None';
}
