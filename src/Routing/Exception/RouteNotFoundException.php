<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing\Exception;

use RuntimeException;

final class RouteNotFoundException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Route not found.');
    }
}
