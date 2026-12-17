<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use Closure;
use Everfrost\Silverweave\Http\Cookie\Cookie;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final readonly class Response
{
    private HeaderBag $headers;
    private int $status;

    /**
     * @param array<array-key, string|list<string>> $headers
     * @param  (Closure():iterable<string>)|null $streamBody
     */
    public function __construct(
        private string $body = '',
        int|HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        private ?Closure $streamBody = null
    ) {
        $statusCode = $status instanceof HttpStatus ? $status->value : $status;
        if (!HttpStatus::isValid($statusCode)) {
            throw new InvalidArgumentException('Invalid HTTP status code.');
        }

        $this->status = $statusCode;
        $this->headers = new HeaderBag($headers);
        $this->validate();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws JsonException
     */
    public static function json(array $data, int|HttpStatus $status = HttpStatus::OK): self
    {
        return new self(
            body: json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            status: $status,
            headers: ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function html(string $body, int|HttpStatus $status = HttpStatus::OK): self
    {
        return new self(
            body: $body,
            status: $status,
            headers: ['Content-Type' => 'text/html; charset=utf-8']
        );
    }

    public static function text(string $body, int|HttpStatus $status = HttpStatus::OK): self
    {
        return new self(
            body: $body,
            status: $status,
            headers: ['Content-Type' => 'text/plain; charset=utf-8']
        );
    }

    public static function redirect(string $location, int|HttpStatus $status = HttpStatus::FOUND): self
    {
        $statusCode = $status instanceof HttpStatus ? $status->value : $status;
        if (!in_array($statusCode, [301, 302, 303, 307, 308], true)) {
            throw new InvalidArgumentException('Invalid HTTP redirect status code.');
        }
        if ($location === '' || preg_match('/[\x00-\x20\x7F]/', $location) === 1) {
            throw new InvalidArgumentException('Invalid redirect location.');
        }

        return new self(
            status: $status,
            headers: ['Location' => $location]
        );
    }

    public static function noContent(): self
    {
        return new self(
            status: HttpStatus::NO_CONTENT
        );
    }

    public function body(): string
    {
        return $this->body;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<array-key, string>
     */
    public function headers(): array
    {
        return $this->headers->all();
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers->get($name, $default);
    }

    public function hasHeader(string $name): bool
    {
        return $this->headers->has($name);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self(
            body: $this->body,
            status: $this->status,
            headers: $this->headers->with($name, $value)->allValues(),
            streamBody: $this->streamBody
        );
    }

    public function withoutHeader(string $name): self
    {
        return new self(
            body: $this->body,
            status: $this->status,
            headers: $this->headers->without($name)->allValues(),
            streamBody: $this->streamBody
        );
    }

    public function httpStatus(): ?HttpStatus
    {
        return HttpStatus::tryFrom($this->status);
    }

    public function isInformational(): bool
    {
        return $this->status < 200;
    }

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function isRedirection(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    public function isClientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    public function isServerError(): bool
    {
        return $this->status >= 500;
    }

    public function isError(): bool
    {
        return $this->isClientError() || $this->isServerError();
    }

    /**
     * @return list<string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers->getAll($name);
    }

    /**
     * @return array<array-key, non-empty-list<string>>
     */
    public function allHeaderValues(): array
    {
        return $this->headers->allValues();
    }

    public function withAddedHeader(string $name, string $value): self
    {
        return new self(
            body: $this->body,
            status: $this->status,
            headers: $this->headers->withAdded($name, $value)->allValues(),
            streamBody: $this->streamBody
        );
    }

    public function withCookie(Cookie $cookie): self
    {
        return $this->withAddedHeader('Set-Cookie', $cookie->toHeader());
    }

    public function allowsBody(?string $requestMethod = null): bool
    {
        if ($requestMethod !== null && strtoupper($requestMethod) === HttpMethod::HEAD->value) {
            return false;
        }

        return !$this->isInformational() && !in_array($this->status(), [204, 205, 304], true);
    }

    private function validate(): void
    {
        if ($this->isStreamed() && $this->body !== '') {
            throw new InvalidArgumentException('A response cannot contain both a body and a stream');
        }
        if (!$this->allowsBody() && ($this->body !== '' || $this->isStreamed())) {
            throw new InvalidArgumentException('This HTTP status code does not allow a response body.');
        }
        if ($this->headers->has('Transfer-Encoding')) {
            throw new InvalidArgumentException('Transfer-Encoding must be managed by the HTTP server.');
        }
        if ($this->isStreamed() && $this->headers->has('Content-Length')) {
            throw new InvalidArgumentException('Content-Length is not supported for streamed responses.');
        }

        $this->validateContentLength();
    }

    private function validateContentLength(): void
    {
        $values = $this->headers->getAll('Content-Length');
        if ($values === []) {
            return;
        }

        if ($this->isInformational() || $this->status === 204) {
            throw new InvalidArgumentException('This HTTP status code does not allow Content-Length.');
        }
        if (count($values) !== 1 || preg_match('/\A[0-9]+\z/', $values[0]) !== 1) {
            throw new InvalidArgumentException('Invalid Content-Length header.');
        }
        if ($this->status === 205 && ltrim($values[0], '0') !== '') {
            throw new InvalidArgumentException('A 205 response must have a zero content length.');
        }
    }

    public function validateForEmission(?string $requestMethod = null): void
    {
        if (!$this->allowsBody($requestMethod)) {
            return;
        }

        $contentLength = $this->header('Content-Length');
        if ($contentLength === null) {
            return;
        }

        $expected = ltrim($contentLength, '0');
        $actual = ltrim((string) strlen($this->body), '0');
        if ($expected !== $actual) {
            throw new InvalidArgumentException('Content-Length does not match the response body size.');
        }
    }

    public static function binary(string $body, string $contentType = 'application/octet-stream', int|HttpStatus $status = HttpStatus::OK): self
    {
        self::validateBinaryContentType($contentType);

        return new self(
            body: $body,
            status: $status,
            headers: [
                'Content-Type' => $contentType,
                'Content-Length' => (string) strlen($body),
                'X-Content-Type-Options' => 'nosniff'
            ]
        );
    }

    private static function validateBinaryContentType(string $contentType): void
    {
        if (preg_match('~\A[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}/[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}\z~', $contentType) !== 1) {
            throw new InvalidArgumentException('Invalid binary content type.');
        }
    }

    public static function download(string $body, string $filename, string $contentType = 'application/octet-stream'): self
    {
        return self::binary($body, $contentType)->withHeader('Content-Disposition', ContentDisposition::attachment($filename));
    }

    public static function downloadFile(string $path, ?string $filename = null, string $contentType = 'application/octet-stream', int $maxBytes = 8388608): self
    {
        if ($maxBytes <= 0 || $maxBytes === PHP_INT_MAX) {
            throw new InvalidArgumentException('Invalid maximum file size.');
        }

        $resolvedPath = realpath($path);
        if ($resolvedPath === false || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            throw new RuntimeException('The requested file is not readable.');
        }

        $body = @file_get_contents($resolvedPath, false, null, 0, $maxBytes + 1);
        if ($body === false) {
            throw new RuntimeException('Unable to read requested file.');
        }
        if (strlen($body) > $maxBytes) {
            throw new RuntimeException('The file exceeds the maximum download size.');
        }

        return self::download(
            body: $body,
            filename: $filename ?? basename($resolvedPath),
            contentType: $contentType
        );
    }

    /**
     * @param Closure(): iterable<string> $producer
     * @param array<array-key, string|list<string>> $headers
     */
    public static function stream(
        Closure $producer,
        int|HttpStatus $status = HttpStatus::OK,
        array $headers = ['Content-Type' => 'application/octet-stream']
    ): self {
        return new self(
            status: $status,
            headers: $headers,
            streamBody: $producer
        );
    }

    public function isStreamed(): bool
    {
        return $this->streamBody !== null;
    }

    /**
     * @return iterable<string>
     */
    public function chunks(): iterable
    {
        if ($this->streamBody === null) {
            return [$this->body];
        }

        return ($this->streamBody)();
    }

    public static function streamFile(
        string $path,
        ?string $filename = null,
        string $contentType = 'application/octet-stream'
    ): self {
        self::validateBinaryContentType($contentType);

        $resolvedPath = realpath($path);
        if ($resolvedPath === false || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            throw new RuntimeException('The requested file is not readable.');
        }

        return self::stream(
            producer: static function () use ($resolvedPath): iterable {
                $handle = @fopen($resolvedPath, 'rb');
                if ($handle === false) {
                    throw new RuntimeException('Unable to open the requested file.');
                }

                try {
                    while (!feof($handle)) {
                        $chunk = fread($handle, 65536);
                        if ($chunk === false) {
                            throw new RuntimeException('Unable to read the requested file.');
                        }
                        if ($chunk === '') {
                            if (feof($handle)) {
                                break;
                            }
                            throw new RuntimeException('Unable to continue reading the requested file.');
                        }
                        yield $chunk;
                    }
                } finally {
                    fclose($handle);
                }
            },
            headers: [
                'Content-Type' => $contentType,
                'Content-Disposition' => ContentDisposition::attachment(
                    $filename ?? basename($resolvedPath)
                ),
                'X-Content-Type-Options' => 'nosniff'
            ]
        );
    }
}
