<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use InvalidArgumentException;

final readonly class RoutePattern
{
    private string $regex;

    /** @var list<string> */
    private array $parameterNames;

    public function __construct(private string $path)
    {
        $segments = explode('/', $path);

        $patterns = [];
        $parameterNames = [];

        foreach ($segments as $segment) {
            if (preg_match('~\A[{]([A-Za-z_][A-Za-z0-9_]*)[}]\z~', $segment, $matches) === 1) {
                $name = $matches[1];

                if (in_array($name, $parameterNames, true)) {
                    throw new InvalidArgumentException('Duplicate route parameter: ' . $name);
                }

                $parameterNames[] = $name;
                $patterns[] = '([^/]+)';

                continue;
            }

            if (str_contains($segment, '{') || str_contains($segment, '}')) {
                throw new InvalidArgumentException('Invalid route parameter syntax.');
            }

            $patterns[] = preg_quote($segment, '~');
        }

        $this->parameterNames = $parameterNames;
        $this->regex = '~\A' . implode('/', $patterns) . '\z~';
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return list<string>
     */
    public function parameterNames(): array
    {
        return $this->parameterNames;
    }

    public function isDynamic(): bool
    {
        return $this->parameterNames !== [];
    }

    /**
     * @return array<string, string>|null
     */
    public function match(string $path): ?array
    {
        if (!$this->isDynamic()) {
            return $this->path === $path ? [] : null;
        }
        if (preg_match($this->regex, $path, $matches) !== 1) {
            return null;
        }

        $parameters = [];

        foreach ($this->parameterNames as $index => $name) {
            $parameters[$name] = $matches[$index + 1];
        }

        return $parameters;
    }
}
