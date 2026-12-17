<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Middleware;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

interface MiddlewareInterface
{
    /**
     * @param Closure(Request): Response $next
     */
    public function process(Request $request, Closure $next): Response;
}
