<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing\Exception;

use RuntimeException;

final class MethodNotAllowedException extends RuntimeException
{
    /**
     * @param list<string> $allowedMethods
     */
    public function __construct(private readonly array $allowedMethods)
    {
        parent::__construct('Method not allowed.');
    }

    /**
     * @return list<string>
     */
    public function allowedMethods(): array
    {
        return $this->allowedMethods;
    }

    public function allowHeader(): string
    {
        return implode(', ', $this->allowedMethods);
    }
}
