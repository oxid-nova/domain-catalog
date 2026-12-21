<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use OxidNova\Domain\Catalog\ProductPosition;

/**
 * The cursor of the public API (architecture document, A.5): a text that only the platform reads. It
 * holds the place of the last item of a page.
 */
final class Cursor
{
    private const string RULE = 'use the value of "next_cursor" of the page before, with the same filters.';

    public static function ofProduct(ProductPosition $position): string
    {
        $time = $position->updatedAt?->format('Y-m-d H:i:s');

        return self::encode(['id' => $position->id] + ($time === null ? [] : ['at' => $time]));
    }

    public static function ofCategory(int $id): string
    {
        return self::encode(['id' => $id]);
    }

    /**
     * @param bool $withTime the list has the filter by update time: its cursor holds a time
     */
    public static function product(?string $cursor, bool $withTime): ?ProductPosition
    {
        if ($cursor === null) {
            return null;
        }
        $values = self::decode($cursor);
        $time = $values['at'] ?? null;
        if ($withTime !== is_string($time)) {
            throw InvalidRequest::parameter('cursor', self::RULE);
        }

        return new ProductPosition(self::idOf($values), is_string($time) ? self::time($time) : null);
    }

    public static function categoryId(?string $cursor): ?int
    {
        return $cursor === null ? null : self::idOf(self::decode($cursor));
    }

    /**
     * @param array<string, int|string> $values
     */
    private static function encode(array $values): string
    {
        return rtrim(strtr(base64_encode(json_encode($values, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decode(string $cursor): array
    {
        $json = base64_decode(strtr($cursor, '-_', '+/'), true);
        $values = $json === false ? null : json_decode($json, true);
        if (!is_array($values)) {
            throw InvalidRequest::parameter('cursor', self::RULE);
        }

        return $values;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function idOf(array $values): int
    {
        $id = $values['id'] ?? null;
        if (!is_int($id) || $id < 1) {
            throw InvalidRequest::parameter('cursor', self::RULE);
        }

        return $id;
    }

    private static function time(string $time): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($time, new DateTimeZone('UTC'));
        } catch (Exception) {
            throw InvalidRequest::parameter('cursor', self::RULE);
        }
    }
}
