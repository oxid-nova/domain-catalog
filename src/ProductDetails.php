<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

/**
 * The values of a product that describe the article. A value that the product does not have is null.
 *
 * @api Other domain modules read the object.
 */
final readonly class ProductDetails
{
    /**
     * @param array<string, mixed> $attributes attribute name => value
     * @param list<array{url: string, position: int}> $media in the order of the position
     */
    public function __construct(
        public ?string $ean,
        public ?int $weightInGrams,
        public ?string $taxClass,
        public array $attributes,
        public array $media,
    ) {
    }
}
