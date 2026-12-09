<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Http;

use Everfrost\Framework\Http\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testItStoresTheHttpMethod(): void
    {
        $request = new Request("GET", "/status");
        self::assertSame("GET", $request->method());
    }

    public function testItNormalizesTheHttpMethodToUppercase(): void
    {
        $request = new Request("post", "/projects");
        self::assertSame("POST", $request->method());
    }

    public function testItStoresThePath(): void
    {
        $request = new Request("GET", "/status");
        self::assertSame("/status", $request->path());
    }

    public function testItStoresQueryParameters(): void
    {
        $request = new Request("GET", "/projects", query: ["page" => "2"]);
        self::assertSame("2", $request->query("page"));
    }

    public function testItReturnsDefaultForMissingQueryParameters(): void
    {
        $request = new Request("GET", "/projects");
        self::assertSame("default", $request->query("missing", "default"));
    }

    public function testItDoesNotModifyInputValues(): void
    {
        $request = new Request("POST", "/login", body: ["password" => " secret "]);
        self::assertSame(" secret ", $request->input("password"));
    }

    public function testItStoresHeaders(): void
    {
        $request = new Request('GET', '/', headers: ['Accept' => 'application/json']);

        self::assertSame('application/json', $request->header('accept'));
        self::assertTrue($request->hasHeader('Accept'));
    }

    public function testItAddsHeadersImmutably(): void
    {
        $request = new Request('GET', '/');

        $modified = $request->withHeader('Accept', 'application/json');

        self::assertFalse($request->hasHeader('Accept'));
        self::assertTrue($modified->hasHeader('Accept'));
    }

    public function testItPreservesHeadersWhenAddingAttributes(): void
    {
        $request = new Request('GET', '/', headers: ['Accept' => 'application/json']);
        $modified = $request->withAttribute('user.id', 42);

        self::assertSame('application/json', $modified->header('Accept'));
        self::assertSame(42, $modified->attribute('user.id'));
    }
}
