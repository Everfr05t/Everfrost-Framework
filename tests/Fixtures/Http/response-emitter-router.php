<?php

declare(strict_types=1);

use Everfrost\Silverweave\Http\Cookie\Cookie;
use Everfrost\Silverweave\Http\HttpStatus;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Http\ResponseEmitter;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$request = (new RequestFactory())->fromGlobals();

try {
    $response = match ($request->path()) {
        '/text' => Response::text('Everfrost')->withHeader('X-Framework', 'Everfrost'),
        '/cookies' => Response::text('Cookies')
            ->withCookie(new Cookie('session', 'abc123'))
            ->withCookie(new Cookie('language', 'fr-FR')),
        '/redirect' => Response::redirect('/dashboard', HttpStatus::SEE_OTHER),
        '/binary' => Response::binary("\x00\x01\xFF"),
        '/stream' => Response::stream(static function (): iterable {
            yield 'First';
            yield 'Second';
            yield 'Third';
        }, headers: ['Content-Type' => 'text/plain; charset=utf-8']),
        '/head' => Response::stream(static function (): iterable {
            throw new RuntimeException('The stream producer must not be executed.');
        }),
        '/no-content' => Response::noContent(),
        '/invalid-length' => Response::text('Everfrost')
            ->withHeader('Content-Length', '100')
            ->withHeader('X-Should-Not-Emit', 'true'),
        default => Response::text('Not Found', HttpStatus::NOT_FOUND)
    };

    (new ResponseEmitter())->emit($response, $request);
} catch (InvalidArgumentException) {
    http_response_code(500);
    header('X-Validation-Failed: true');

    echo 'Invalid response';
} catch (RuntimeException) {
    http_response_code(500);
    header('X-Producer-Executed: true');
}
