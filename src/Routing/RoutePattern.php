<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use InvalidArgumentException;

final readonly class RoutePattern
{
    /** @var list<string> */
    private array $parameterNames;

    /** @var list<string> */
    private array $optionalParameterNames;

    /**
     * @var list<array{
     *      literal: string,
     *      name: string|null,
     *      optional: bool
     * }>
     */
    private array $segments;

    /** @var array<string, string> */
    private array $compiledConstraints;

    /**
     * @param array<string, string> $constraints
     */
    public function __construct(private string $path, private array $constraints = [])
    {
        $this->validatePath();

        $segments = [];
        $parameterNames = [];
        $optionalParameterNames = [];
        $optionalFound = false;

        foreach (self::splitPath($path) as $segment) {
            if (preg_match('~\A[{]([A-Za-z_][A-Za-z0-9_]*)([?]?)[}]\z~', $segment, $matches) === 1) {
                $name = $matches[1];
                $optional = $matches[2] === '?';

                if (in_array($name, $parameterNames, true)) {
                    throw new InvalidArgumentException('Duplicate route parameter: ' . $name);
                }

                if ($optionalFound && !$optional) {
                    throw new InvalidArgumentException('Required segments cannot follow optional parameters.');
                }

                $parameterNames[] = $name;

                if ($optional) {
                    $optionalFound = true;
                    $optionalParameterNames[] = $name;
                }

                $segments[] = [
                    'literal' => '',
                    'name' => $name,
                    'optional' => $optional,
                ];

                continue;
            }

            if (str_contains($segment, '{') || str_contains($segment, '}')) {
                throw new InvalidArgumentException('Invalid route parameter syntax.');
            }
            if ($optionalFound) {
                throw new InvalidArgumentException('Required segments cannot follow optional parameters.');
            }

            $segments[] = [
                'literal' => $segment,
                'name' => null,
                'optional' => false,
            ];
        }

        $this->segments = $segments;
        $this->parameterNames = $parameterNames;
        $this->optionalParameterNames = $optionalParameterNames;

        $this->compiledConstraints = $this->compileConstraints();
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

    /**
     * @return list<string>
     */
    public function optionalParameterNames(): array
    {
        return $this->optionalParameterNames;
    }

    /**
     * @return array<string, string>
     */
    public function constraints(): array
    {
        return $this->constraints;
    }

    public function isDynamic(): bool
    {
        return $this->parameterNames !== [];
    }

    public function isOptional(string $name): bool
    {
        return in_array($name, $this->optionalParameterNames, true);
    }

    /**
     * @return array<string, string>|null
     */
    public function match(string $path): ?array
    {
        if (!$this->isDynamic()) {
            return $this->path === $path ? [] : null;
        }
        if (!str_starts_with($path, '/')) {
            return null;
        }

        $values = self::splitPath($path);
        $parameters = [];

        if (count($values) > count($this->segments)) {
            return null;
        }

        foreach ($this->segments as $index => $segment) {
            if (!isset($values[$index])) {
                if ($segment['optional']) {
                    continue;
                }

                return null;
            }

            $value = $values[$index];
            $name = $segment['name'];

            if ($name === null) {
                if ($segment['literal'] !== $value) {
                    return null;
                }

                continue;
            }

            if ($value === '') {
                return null;
            }

            if (isset($this->compiledConstraints[$name])
                && preg_match($this->compiledConstraints[$name], $value) !== 1) {
                return null;
            }

            $parameters[$name] = $value;
        }

        return $parameters;
    }

    /**
     * @return list<string>
     */
    private static function splitPath(string $path): array
    {
        if ($path === '/') {
            return [];
        }

        return explode('/', substr($path, 1));
    }

    /**
     * @return array<string, string>
     */
    private function compileConstraints(): array
    {
        $compiled = [];

        foreach ($this->constraints as $name => $constraint) {
            if (!in_array($name, $this->parameterNames, true)) {
                throw new InvalidArgumentException('Unknown route parameter: ' . $name);
            }
            if ($constraint === '' || str_contains($constraint, '~')) {
                throw new InvalidArgumentException('Invalid route constraint: ' . $name);
            }

            $regex = '~\A(?:' . $constraint . ')\z~';
            if (@preg_match($regex, '') === false) {
                throw new InvalidArgumentException('Invalid route constraint: ' . $name);
            }

            $compiled[$name] = $regex;
        }

        return $compiled;
    }

    private function validatePath(): void
    {
        $path = preg_replace('~(?<=/)[{][A-Za-z_][A-Za-z0-9_]*[?][}](?=/|\z)~', '', $this->path) ?? $this->path;
        if (!str_starts_with($this->path, '/') || str_contains($path, '?') || str_contains($path, '#') || str_contains($path, '\\')
                || preg_match('/[\x00-\x20\x7F]/', $path) === 1) {
            throw new InvalidArgumentException('Invalid route path.');
        }
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public function generate(array $parameters = []): string
    {
        foreach (array_keys($parameters) as $name) {
            if (!in_array($name, $this->parameterNames, true)) {
                throw new InvalidArgumentException('Unknown route parameter: '. $name);
            }
        }

        $parts = [];
        $expected = [];
        $optionalOmitted = false;

        foreach ($this->segments as $segment) {
            $name = $segment['name'];
            if ($name === null) {
                $parts[] = $segment['literal'];
                continue;
            }

            if (!isset($parameters[$name])) {
                if (!$segment['optional']) {
                    throw new InvalidArgumentException('Missing route parameter: ' . $name);
                }

                $optionalOmitted = true;
                continue;
            }

            if ($optionalOmitted) {
                throw new InvalidArgumentException('Optional route parameters cannot be skipped.');
            }

            $value = (string) $parameters[$name];
            if ($value === '' || $value === '.' || $value === '..' || str_contains($value, '/') || str_contains($value, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                throw new InvalidArgumentException('Invalid route parameter: ' . $name);
            }

            $encoded = rawurlencode($value);

            $parts[] = $encoded;
            $expected[$name] = $encoded;
        }

        $path = '/' . implode('/', $parts);
        if ($this->match($path) !== $expected) {
            throw new InvalidArgumentException('Generated path does not match route pattern.');
        }

        return $path;
    }
}
