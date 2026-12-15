<?php


declare(strict_types=1);

namespace Everfrost\Framework\Tests\Routing;

use Everfrost\Framework\Routing\RoutePattern;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoutePatternTest extends TestCase
{
    public function testItMatchesStaticPaths(): void
    {
        $pattern = new RoutePattern('/projects');


        self::assertFalse($pattern->isDynamic());
        self::assertSame('/projects', $pattern->path());
        self::assertSame([], $pattern->parameterNames());


        self::assertSame([], $pattern->match('/projects'));
        self::assertNull($pattern->match('/clients'));
    }


    public function testItMatchesDynamicPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}');


        self::assertTrue($pattern->isDynamic());


        self::assertSame(
            ['id'],
            $pattern->parameterNames()
        );


        self::assertSame(
            ['id' => '42'],
            $pattern->match('/projects/42')
        );
    }


    public function testItExtractsMultipleParameters(): void
    {
        $pattern = new RoutePattern(
            '/clients/{clientId}/projects/{projectId}'
        );


        self::assertSame(
            ['clientId', 'projectId'],
            $pattern->parameterNames()
        );


        self::assertSame(
            [
                'clientId' => '15',
                'projectId' => '42',
            ],
            $pattern->match('/clients/15/projects/42')
        );
    }


    public function testItRejectsNonMatchingPaths(): void
    {
        $pattern = new RoutePattern('/projects/{id}');


        self::assertNull($pattern->match('/projects'));
        self::assertNull($pattern->match('/projects/'));
        self::assertNull($pattern->match('/projects/42/'));
        self::assertNull($pattern->match('/clients/42'));
        self::assertNull($pattern->match('/projects/42/edit'));
    }


    public function testItEscapesStaticSegments(): void
    {
        $pattern = new RoutePattern('/api.v1/{id}');


        self::assertSame(
            ['id' => '42'],
            $pattern->match('/api.v1/42')
        );


        self::assertNull($pattern->match('/apiXv1/42'));
    }


    public function testItPreservesEncodedParameters(): void
    {
        $pattern = new RoutePattern('/rooms/{room}');


        self::assertSame(
            ['room' => 'main%20hall'],
            $pattern->match('/rooms/main%20hall')
        );
    }


    public function testItRejectsDuplicateParameters(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );


        $this->expectExceptionMessageIs(
            'Duplicate route parameter: id'
        );


        new RoutePattern('/projects/{id}/members/{id}');
    }


    #[DataProvider('invalidPatternProvider')]
    public function testItRejectsInvalidPatterns(
        string $path
    ): void {
        $this->expectException(
            InvalidArgumentException::class
        );


        $this->expectExceptionMessageIs(
            'Invalid route parameter syntax.'
        );


        new RoutePattern($path);
    }


    /**
     * @return array<string, array{string}>
     */
    public static function invalidPatternProvider(): array
    {
        return [
            'empty-name' => ['/projects/{}'],
            'unclosed' => ['/projects/{id'],
            'unopened' => ['/projects/id}'],
            'numeric-name' => ['/projects/{42}'],
            'invalid-character' => ['/projects/{project-id}'],
            'partial-segment' => ['/projects/id-{id}'],
        ];
    }
}
