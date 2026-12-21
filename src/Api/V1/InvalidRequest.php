<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use RuntimeException;

/**
 * A query parameter of a request is not valid. The message is the cause, for the caller of the API.
 */
final class InvalidRequest extends RuntimeException
{
    public static function parameter(string $name, string $rule): self
    {
        return new self(sprintf('The parameter "%s" is not valid: %s', $name, $rule));
    }
}
