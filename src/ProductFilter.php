<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

use DateTimeImmutable;

/**
 * The products that a caller wants. Without a value, each product.
 *
 * @api Other domain modules create the object.
 */
final readonly class ProductFilter
{
    /**
     * @param DateTimeImmutable|null $updatedSince only products that changed at this time or later
     * @param string|null $category only products of the category with this key
     */
    public function __construct(public ?DateTimeImmutable $updatedSince = null, public ?string $category = null)
    {
    }
}
