<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Http;

use Everfrost\Framework\Http\RequestFactory;
use PHPUnit\Framework\TestCase;

final class RequestFactoryTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SERVER = [];
        $_GET = [];
        $_POST = [];
    }

    public function testItCreatesARequestFromGlobals(): void
    {
        $_SERVER["REQUEST_METHOD"] = "POST";
        $_SERVER["REQUEST_URI"] = "/projects?page=2";

        $_GET = ["page" => "2"];
        $_POST = ["name" => "Everfrost"];

        $request = (new RequestFactory())->fromGlobals();
        self::assertSame('POST', $request->method());
        self::assertSame('/projects', $request->path());
        self::assertSame('2', $request->query("page"));
        self::assertSame("Everfrost", $request->input("name"));
    }

    public function testItUsesDefaultsWhenServerValuesAreMissing(): void
    {
        $_SERVER = [];
        $_GET = [];
        $_POST = [];

        $request = (new RequestFactory())->fromGlobals();

        self::assertSame("GET", $request->method());
        self::assertSame("/", $request->path());
    }

    public function testItExtractsHttpHeaders(): void
    {
        $_SERVER = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/api/projects',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ACCEPT_LANGUAGE' => 'fr-FR',
            'CONTENT_TYPE' => 'application/json',
            'CONTENT_LENGTH' => '42',
        ];
        $_GET = [];
        $_POST = [];

        $request = (new RequestFactory())->fromGlobals();

        self::assertSame('application/json', $request->header('Accept'));
        self::assertSame('fr-FR', $request->header('Accept-Language'));
        self::assertSame('application/json', $request->header('Content-Type'));
        self::assertSame('42', $request->header('Content-Length'));
    }

    public function testItIgnoresHttpProxy(): void
    {
        $_SERVER = ['HTTP_PROXY' => 'http://example.com'];
        $_GET = [];
        $_POST = [];

        $request = (new RequestFactory())->fromGlobals();

        self::assertFalse($request->hasHeader('Proxy'));
    }
}
