<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http\Cookie;

use InvalidArgumentException;

final readonly class Cookie
{
    public function __construct(
        private string $name,
        private string $value = '',
        private ?int $maxAge = null,
        private string $path = '/',
        private ?string $domain = null,
        private bool $secure = true,
        private bool $httpOnly = true,
        private SameSite $sameSite = SameSite::LAX
    ) {
        $this->validate();
    }

    public function name(): string
    {
        return $this->name;
    }

    public function value(): string
    {
        return $this->value;
    }

    public static function expired(
        string $name,
        string $path = '/',
        ?string $domain = null,
        bool $secure = true,
        bool $httpOnly = true,
        SameSite $sameSite = SameSite::LAX
    ): self {
        return new self(
            name: $name,
            maxAge: 0,
            path: $path,
            domain: $domain,
            secure: $secure,
            httpOnly: $httpOnly,
            sameSite: $sameSite
        );
    }

    public function toHeader(): string
    {
        $parts = [
            $this->name . '=' . rawurlencode($this->value), 'Path=' . $this->path
        ];

        if ($this->domain !== null) {
            $parts[] = 'Domain=' . $this->domain;
        }
        if ($this->maxAge !== null) {
            $parts[] = 'Max-Age=' . $this->maxAge;
            if ($this->maxAge === 0) {
                $parts[] = 'Expires=Thu, 01 Jan 1970 00:00:00 GMT';
            }
        }
        if ($this->secure) {
            $parts[] = "Secure";
        }
        if ($this->httpOnly) {
            $parts[] = "HttpOnly";
        }

        $parts[] = 'SameSite=' . $this->sameSite->value;

        return implode('; ', $parts);
    }

    private function validate(): void
    {
        if (preg_match('/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/', $this->name) !== 1) {
            throw new InvalidArgumentException('Invalid cookie name.');
        }
        if (!str_starts_with($this->path, '/') || preg_match('/[\x00-\x20\x3B\x7F-\xFF]/', $this->path) === 1) {
            throw new InvalidArgumentException('Invalid cookie path.');
        }
        if ($this->domain !== null && filter_var($this->domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new InvalidArgumentException('Invalid cookie domain.');
        }
        if ($this->maxAge !== null && $this->maxAge < 0) {
            throw new InvalidArgumentException('Cookie max age cannot be negative.');
        }
        if ($this->sameSite === SameSite::NONE && !$this->secure) {
            throw new InvalidArgumentException('SameSite=None requires a secure cookie.');
        }

        $name = strtolower($this->name);
        if (str_starts_with($name, '__secure-') && !$this->secure) {
            throw new InvalidArgumentException('Secured-prefixed cookies require the Secure attribute.');
        }
        if (str_starts_with($name, '__host-') && (!$this->secure || $this->domain !== null || $this->path !== '/')) {
            throw new InvalidArgumentException('Host-prefixed cookies require Secure, Path=/ and no Domain.');
        }
        if (str_starts_with($name, '__http-') || str_starts_with($name, '__host-http-') && (!$this->secure || $this->httpOnly)) {
            throw new InvalidArgumentException('HTTP-prefixed cookies require Secure and HttpOnly');
        }
    }
}
