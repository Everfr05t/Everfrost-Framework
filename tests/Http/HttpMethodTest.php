<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Http;

use Everfrost\Silverweave\Http\HttpMethod;
use PHPUnit\Framework\TestCase;

final class HttpMethodTest extends TestCase
{
    public function testItProvidesHttpMethodValues(): void
    {
        self::assertSame('GET', HttpMethod::GET->value);
        self::assertSame('POST', HttpMethod::POST->value);
        self::assertSame('PATCH', HttpMethod::PATCH->value);
    }

    public function testItIdentifiesSafeMethods(): void
    {
        self::assertTrue(HttpMethod::GET->isSafe());
        self::assertTrue(HttpMethod::HEAD->isSafe());
        self::assertTrue(HttpMethod::OPTIONS->isSafe());
        self::assertTrue(HttpMethod::TRACE->isSafe());

        self::assertFalse(HttpMethod::POST->isSafe());
        self::assertFalse(HttpMethod::PUT->isSafe());
        self::assertFalse(HttpMethod::DELETE->isSafe());
    }

    public function testItIdentifiesIdempotentMethods(): void
    {
        self::assertTrue(HttpMethod::GET->isIdempotent());
        self::assertTrue(HttpMethod::PUT->isIdempotent());
        self::assertTrue(HttpMethod::DELETE->isIdempotent());

        self::assertFalse(HttpMethod::POST->isIdempotent());
        self::assertFalse(HttpMethod::PATCH->isIdempotent());
        self::assertFalse(HttpMethod::CONNECT->isIdempotent());
    }
}
