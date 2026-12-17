<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use Everfrost\Silverweave\Http\Request;

final readonly class RouteMatch
{
    public const PARAMETERS_ATTRIBUTE = 'route.parameters';

    /**
     * @param array<string, string> $parameters
     */
    public function __construct(private Route $route, private array $parameters = [])
    {
    }

    public function route(): Route
    {
        return $this->route;
    }

    /**
     * @return array<string, string>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    public function parameter(string $name, ?string $default = null): ?string
    {
        return $this->parameters[$name] ?? $default;
    }

    public function hasParameter(string $name): bool
    {
        return isset($this->parameters[$name]);
    }

    public function applyTo(Request $request): Request
    {
        return $request->withAttribute(self::PARAMETERS_ATTRIBUTE, $this->parameters);
    }
}
