<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use OxidNova\KernelContracts\Api\ApiRequest;

/**
 * The parameter "limit" of the public API: 1 to 500, 100 when the request has none (OpenAPI file).
 */
final class Limit
{
    private const int DEFAULT = 100;
    private const int MAXIMUM = 500;

    public static function from(ApiRequest $request): int
    {
        $limit = $request->query('limit');
        if ($limit === null) {
            return self::DEFAULT;
        }
        if (preg_match('/^[1-9][0-9]{0,2}$/', $limit) !== 1 || (int) $limit > self::MAXIMUM) {
            throw InvalidRequest::parameter('limit', 'use a whole number from 1 to ' . self::MAXIMUM . '.');
        }

        return (int) $limit;
    }
}
