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
}
