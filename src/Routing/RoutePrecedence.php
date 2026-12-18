<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

final class RoutePrecedence
{
    public static function compare(Route $first, Route $second): int
    {
        $firstSegments = self::segments($first);
        $secondSegments = self::segments($second);

        $length = min(count($firstSegments), count($secondSegments));

        for ($index = 0; $index < $length; ++$index) {
            $comparison = self::rank($secondSegments[$index]) <=> self::rank($firstSegments[$index]);

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return count($firstSegments) <=> count($secondSegments);
    }

    public static function signature(Route $route): string
    {
        return serialize([$route->method(), self::segments($route)]);
    }

    /**
     * @return list<array{
     *      literal: string|null,
     *      constraint: string|null,
     *      optional: bool
     * }>
     */
    private static function segments(Route $route): array
    {
        if ($route->path() === '/') {
            return [];
        }

        $parameterTokens = [];
        $optionalNames = $route->optionalParameterNames();
        $constraints = $route->constraints();

        foreach ($route->parameterNames() as $name) {
            $optional = in_array($name, $optionalNames, true);

            $token = '{' . $name . ($optional ? '?' : '') . '}';
            $parameterTokens[$token] = $name;
        }

        $segments = [];

        foreach (explode('/', substr($route->path(), 1)) as $segment) {
            $name = $parameterTokens[$segment] ?? null;
            if ($name === null) {
                $segments[] = [
                    'literal' => $segment,
                    'constraint' => null,
                    'optional' => false
                ];

                continue;
            }

            $segments[] = [
                'literal' => null,
                'constraint' => $constraints[$name] ?? null,
                'optional' => in_array($name, $optionalNames, true)
            ];
        }

        return $segments;
    }

    /**
     * @param array{
     *      literal: string|null,
     *      constraint: string|null,
     *      optional: bool
     * } $segment
     */
    private static function rank(array $segment): int
    {
        if ($segment['literal'] !== null) {
            return 5;
        }
        if (!$segment['optional']) {
            return $segment['constraint'] !== null ? 4 : 3;
        }

        return $segment['constraint'] !== null ? 2 : 1;
    }
}
