<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

use DateTimeImmutable;

/**
 * A product of the catalog. The business key is the SKU; a variant names its parent product.
 *
 * @api Other domain modules read the object.
 */
final readonly class Product
{
    /**
     * @param array<string, string> $name language (BCP 47) => text
     * @param array<string, string> $description language (BCP 47) => text
     * @param list<string> $categories the keys of the categories of the product
     */
    public function __construct(
        public int $id,
        public string $sku,
        public ?string $parentSku,
        public bool $active,
        public DateTimeImmutable $updatedAt,
        public ProductDetails $details,
        public array $name,
        public array $description,
        public array $categories,
    ) {
    }
}
