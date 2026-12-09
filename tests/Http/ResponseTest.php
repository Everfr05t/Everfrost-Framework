<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Http;

use Everfrost\Framework\Http\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testItStoresItsState(): void
    {
        $response = new Response('Hello Everfrost', 200, ['Content-Type' => 'text/plain']);
        self::assertSame('Hello Everfrost', $response->body());
        self::assertSame(200, $response->status());
        self::assertSame(['Content-Type' => 'text/plain'], $response->headers());
    }

    public function testItCreateAJsonResponse(): void
    {
        $response = Response::json(['status' => 'ok']);
        self::assertSame(200, $response->status());
        self::assertSame('application/json; charset=utf-8', $response->headers()['Content-Type']);
        self::assertSame('{"status":"ok"}', $response->body());
    }

    public function testJsonCanUseAnotherStatusCode(): void
    {
        $response = Response::json(['error' => 'Not Found'], 404);
        self::assertSame(404, $response->status());
    }

    public function testItAddsHeadersImmutably(): void
    {
        $response = new Response('Hello');
        $modified = $response->withHeader('Cache-Control', 'no-store');

        self::assertFalse($response->hasHeader('Cache-Control'));
        self::assertSame('no-store', $modified->header('cache-control'));
    }

    public function testItRemovesHeadersImmutably(): void
    {
        $response = Response::json(['status' => 'ok']);
        $modified = $response->withoutHeader('Content-Type');

        self::assertTrue($response->hasHeader('Content-Type'));
        self::assertFalse($modified->hasHeader('Content-Type'));
    }
}
