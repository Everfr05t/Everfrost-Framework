<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Http;

use Everfrost\Framework\Http\HttpStatus;
use Everfrost\Framework\Http\Response;
use InvalidArgumentException;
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

    public function testItAcceptsTypedHttpStatuses(): void
    {
        $response = new Response(status: HttpStatus::CREATED);
        self::assertSame(201, $response->status());

        self::assertSame(HttpStatus::CREATED, $response->httpStatus());
    }

    public function testJsonAcceptsTypedHttpStatuses(): void
    {
        $response = Response::json(['error' => 'Not Found'], HttpStatus::NOT_FOUND);

        self::assertSame(404, $response->status());
        self::assertTrue($response->isClientError());
        self::assertTrue($response->isError());
    }

    public function testItRejectsStatusesBelowValidRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Response(status: 99);
    }

    public function testItRejectsStatusesAboveValidRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Response(status: 600);
    }

    public function testItSupportsUnlistedStatusCodes(): void
    {
        $response = new Response(status: 299);

        self::assertSame(299, $response->status());
        self::assertNull($response->httpStatus());
        self::assertTrue($response->isSuccessful());
    }

    public function testItIdentifiesResponseCategories(): void
    {
        self::assertTrue((new Response(status: 100))->isInformational());
        self::assertTrue((new Response(status: 200))->isSuccessful());
        self::assertTrue((new Response(status: 302))->isRedirection());
        self::assertTrue((new Response(status: 404))->isClientError());
        self::assertTrue((new Response(status: 500))->isServerError());
    }

    public function testItPreservesStatusWhenAddingHeaders(): void
    {
        $response = new Response(status: HttpStatus::CREATED);
        $modified = $response->withHeader('Location', '/projects/1');
        self::assertSame(201, $modified->status());

        self::assertSame(HttpStatus::CREATED, $modified->httpStatus());
    }
}
