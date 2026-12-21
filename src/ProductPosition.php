<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

use DateTimeImmutable;

/**
 * The place of a product in the order of a product list: the next products come after it.
 *
 * @api Other domain modules create the object.
 */
final readonly class ProductPosition
{
    /**
     * @param DateTimeImmutable|null $updatedAt the update time of the product, for a list with the filter
     *                                          by update time; null for a list without it
     */
    public function __construct(public int $id, public ?DateTimeImmutable $updatedAt = null)
    {
    }

    public static function ofProduct(Product $product, ProductFilter $filter): self
    {
        return new self($product->id, $filter->updatedSince === null ? null : $product->updatedAt);
    }
}
