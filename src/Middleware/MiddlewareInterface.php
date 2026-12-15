<?php

declare(strict_types=1);

namespace Everfrost\Framework\Middleware;

use Closure;
use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;

interface MiddlewareInterface
{
    /**
     * @param Closure(Request): Response $next
     */
    public function process(Request $request, Closure $next): Response;
}
